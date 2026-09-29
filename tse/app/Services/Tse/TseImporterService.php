<?php

namespace App\Services\Tse;

use App\Events\ResultsUpdated;
use App\Models\Candidate;
use App\Models\City;
use App\Models\Election;
use App\Models\Office;
use App\Models\Party;
use App\Models\ResultUpdate;
use App\Models\State;
use App\Models\VoteTotal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Orquestra todo o ciclo:
 *   1. importMetadata()  -> partidos, cargos, UFs, municípios
 *   2. importCandidates() -> candidatos por UF/cargo
 *   3. importTotals()     -> totais nacional / estadual / municipal
 *
 * Cada chamada é idempotente (upsert), então pode rodar a cada N segundos.
 */
class TseImporterService
{
    public function __construct(
        private TseEndpointResolver $resolver,
        private TseHttpClient       $http,
        private TsePayloadParser    $parser,
    ) {}

    public static function makeFor(Election $election): self
    {
        return new self(
            new TseEndpointResolver(env('TSE_BASE_URL'), $election->year, $election->tse_code),
            new TseHttpClient(),
            new TsePayloadParser()
        );
    }

    /* ------------------------------------------------------------------ */

    public function importMetadata(): void
    {
        // Cabeçalho geral
        $header = $this->http->getJson($this->resolver->commonHeader(), 'header');
        if ($header) {
            $this->saveOfficesFromHeader($header);
            foreach ($this->parser->parseParties($header) as $row) {
                if (!$row['number']) continue;
                Party::updateOrCreate(
                    ['number' => $row['number']],
                    ['abbreviation' => $row['abbreviation'], 'name' => $row['name']]
                );
            }
        }

        // UFs
        $statesPayload = $this->http->getJson($this->resolver->statesIndex(), 'states');
        if ($statesPayload) {
            foreach ($this->parser->parseStates($statesPayload) as $row) {
                if (!$row['uf']) continue;
                State::updateOrCreate(
                    ['uf' => $row['uf']],
                    ['name' => $row['name'], 'tse_code' => $row['tse_code']]
                );
            }
        }

        // Municípios por UF (em paralelo)
        $urls = State::pluck('uf')->mapWithKeys(fn($uf) => [
            $uf => $this->resolver->citiesIndex($uf),
        ])->toArray();

        $payloads = $this->http->getMany(array_values($urls), 'cities');
        foreach ($urls as $uf => $url) {
            if (empty($payloads[$url])) continue;
            $stateId = State::where('uf', $uf)->value('id');
            foreach ($this->parser->parseCities($payloads[$url]) as $row) {
                if (!$row['tse_code']) continue;
                City::updateOrCreate(
                    ['state_id' => $stateId, 'tse_code' => $row['tse_code']],
                    ['name' => $row['name'], 'is_capital' => $row['is_capital']]
                );
            }
        }
    }

    public function importCandidates(Election $election): void
    {
        $offices = Office::all();
        $states  = State::all();
        $urlMap  = [];

        foreach ($states as $state) {
            foreach ($offices as $office) {
                if ($office->scope === 'federal' && $state->uf !== 'BR') continue;
                $url = $this->resolver->candidatesByOffice($state->uf, $office->tse_code);
                $urlMap[$url] = ['state' => $state, 'office' => $office];
            }
        }

        $payloads = $this->http->getMany(array_keys($urlMap), 'candidates');

        foreach ($payloads as $url => $payload) {
            if (!$payload) continue;
            $ctx = $urlMap[$url];

            DB::transaction(function () use ($payload, $ctx, $election) {
                foreach ($this->parser->parseCandidates($payload) as $row) {
                    if (!$row['tse_code']) continue;

                    $partyId = Party::where('number', $row['party_number'])->value('id');
                    if (!$partyId) {
                        $partyId = Party::create([
                            'number'       => $row['party_number'],
                            'abbreviation' => $row['party_abbr'] ?? 'N/A',
                            'name'         => $row['party_abbr'] ?? 'Partido '. $row['party_number'],
                        ])->id;
                    }

                    Candidate::updateOrCreate(
                        ['election_id' => $election->id, 'tse_code' => $row['tse_code']],
                        [
                            'office_id'   => $ctx['office']->id,
                            'party_id'    => $partyId,
                            'state_id'    => $ctx['state']->id,
                            'number'      => $row['number'],
                            'legal_name'  => $row['legal_name'] ?? '',
                            'ballot_name' => $row['ballot_name'] ?? $row['legal_name'] ?? '',
                            'photo_url'   => $row['photo_url'],
                            'gender'      => $row['gender'],
                            'is_elected'  => $row['is_elected'],
                        ]
                    );
                }
            });
        }
    }

    /**
     * Importa totais de votos (nacional, estadual, municipal).
     * É a função chamada repetidamente durante a apuração.
     */
    public function importTotals(Election $election): void
    {
        $offices = Office::all();

        // Nacional (presidente)
        foreach ($offices->where('scope', 'federal') as $office) {
            $url = $this->resolver->nationalResult($office->tse_code);
            $payload = $this->http->getJson($url, 'totals.national');
            if ($payload) {
                $this->saveTotal($election, $office, 'federal', null, null, $payload);
            }
        }

        // Estadual (governador, senador, dep federal/estadual)
        $stateUrlMap = [];
        foreach (State::all() as $state) {
            foreach ($offices->whereIn('scope', ['state','federal']) as $office) {
                $url = $this->resolver->stateResult($state->uf, $office->tse_code);
                $stateUrlMap[$url] = ['state' => $state, 'office' => $office];
            }
        }
        $payloads = $this->http->getMany(array_keys($stateUrlMap), 'totals.state');
        foreach ($payloads as $url => $payload) {
            if (!$payload) continue;
            $ctx = $stateUrlMap[$url];
            $this->saveTotal($election, $ctx['office'], 'state', $ctx['state']->id, null, $payload);
        }

        // Municipal (prefeito, vereador) — cuidado: cargas grandes
        $cityUrlMap = [];
        foreach (City::with('state:id,uf')->get() as $city) {
            foreach ($offices->where('scope', 'city') as $office) {
                $url = $this->resolver->cityResult($city->state->uf, $city->tse_code, $office->tse_code);
                $cityUrlMap[$url] = ['city' => $city, 'office' => $office];
            }
        }

        // Processa em chunks para não estourar memória
        foreach (array_chunk(array_keys($cityUrlMap), 200) as $batch) {
            $payloads = $this->http->getMany($batch, 'totals.city');
            foreach ($payloads as $url => $payload) {
                if (!$payload) continue;
                $ctx = $cityUrlMap[$url];
                $this->saveTotal($election, $ctx['office'], 'city', null, $ctx['city']->id, $payload);
            }
        }
    }

    /* ------------------------------------------------------------------ */

    private function saveTotal(Election $e, Office $office, string $scope, ?int $stateId, ?int $cityId, array $payload): void
    {
        $agg = $this->parser->parseAggregate($payload);

        // Total agregado (sem candidato)
        VoteTotal::updateOrCreate(
            [
                'election_id'  => $e->id,
                'office_id'    => $office->id,
                'scope'        => $scope,
                'state_id'     => $stateId,
                'city_id'      => $cityId,
                'candidate_id' => null,
            ],
            $agg + ['snapshot_at' => $agg['snapshot_at'] ?? now()]
        );

        // Por candidato (se vier no payload)
        $list = $payload['cand'] ?? $payload['candidatos'] ?? [];
        foreach ($list as $c) {
            $tseCode = (string) ($c['sqcand'] ?? $c['sq'] ?? '');
            if (!$tseCode) continue;
            $candidate = Candidate::where('election_id', $e->id)->where('tse_code', $tseCode)->first();
            if (!$candidate) continue;

            VoteTotal::updateOrCreate(
                [
                    'election_id'  => $e->id,
                    'office_id'    => $office->id,
                    'scope'        => $scope,
                    'state_id'     => $stateId,
                    'city_id'      => $cityId,
                    'candidate_id' => $candidate->id,
                ],
                [
                    'nominal_votes'     => (int) ($c['vap']  ?? $c['v'] ?? 0),
                    'percent_processed' => (float) ($agg['percent_processed'] ?? 0),
                    'snapshot_at'       => $agg['snapshot_at'] ?? now(),
                ]
            );

            if (!empty($c['e']) || !empty($c['eleito'])) {
                $candidate->is_elected = true;
                $candidate->save();
            }
        }

        // Registra atualização e dispara evento de broadcast
        $update = ResultUpdate::create([
            'election_id'       => $e->id,
            'office_id'         => $office->id,
            'scope'             => $scope,
            'state_id'          => $stateId,
            'city_id'           => $cityId,
            'percent_processed' => $agg['percent_processed'] ?? 0,
            'summary'           => $agg,
            'snapshot_at'       => $agg['snapshot_at'] ?? now(),
        ]);

        try { event(new ResultsUpdated($update)); }
        catch (\Throwable $ex) { Log::warning('Broadcast falhou: '.$ex->getMessage()); }
    }

    private function saveOfficesFromHeader(array $header): void
    {
        $list = $header['cargos'] ?? $header['c'] ?? [];

        // Defaults com base nos códigos clássicos do TSE.
        $defaults = [
            '1'  => ['name' => 'Presidente',         'scope' => 'federal','order' => 1],
            '3'  => ['name' => 'Governador',         'scope' => 'state',  'order' => 2],
            '5'  => ['name' => 'Senador',            'scope' => 'state',  'order' => 3],
            '6'  => ['name' => 'Deputado Federal',   'scope' => 'state',  'order' => 4],
            '7'  => ['name' => 'Deputado Estadual',  'scope' => 'state',  'order' => 5],
            '8'  => ['name' => 'Deputado Distrital', 'scope' => 'state',  'order' => 5],
            '11' => ['name' => 'Prefeito',           'scope' => 'city',   'order' => 6],
            '13' => ['name' => 'Vereador',           'scope' => 'city',   'order' => 7],
        ];

        foreach ($defaults as $code => $info) {
            Office::updateOrCreate(
                ['tse_code' => $code],
                ['name' => $info['name'], 'scope' => $info['scope'], 'display_order' => $info['order']]
            );
        }

        // Sobrescreve com o que veio do TSE, se vier
        foreach ($list as $row) {
            $code = (string) ($row['cd'] ?? $row['cod'] ?? '');
            if (!$code) continue;
            Office::updateOrCreate(
                ['tse_code' => $code],
                ['name' => $row['ds'] ?? $row['nome'] ?? "Cargo {$code}"]
            );
        }
    }
}
