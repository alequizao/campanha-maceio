<?php

namespace App\Services\Tse;

/**
 * Os JSONs do TSE têm chaves abreviadas em maiúsculas tipo "vap" (votos apurados),
 * "pvap" (% válidos), "tvr" (totalização parcial) etc.
 * Este parser converte cada bloco em arrays normalizados com nomes legíveis.
 *
 * Como o TSE muda nomes ao longo dos ciclos, mantemos uma camada de mapeamento
 * defensiva: o parser tenta múltiplos aliases por campo e cai para null.
 */
class TsePayloadParser
{
    /** Tenta extrair os campos de totalização agregada do payload. */
    public function parseAggregate(array $p): array
    {
        return [
            'eligible_voters'    => $this->intOf($p, ['e','tape','tap_e','eleitores_aptos']),
            'attended'           => $this->intOf($p, ['c','tcomp','comparecimento']),
            'abstentions'        => $this->intOf($p, ['a','abs','abstencao']),
            'valid_votes'        => $this->intOf($p, ['vv','tvv','votos_validos']),
            'null_votes'         => $this->intOf($p, ['vn','tvn','votos_nulos']),
            'blank_votes'        => $this->intOf($p, ['vb','tvb','votos_brancos']),
            'nominal_votes'      => $this->intOf($p, ['vnom','tvnom','votos_nominais']),
            'legend_votes'       => $this->intOf($p, ['vleg','tvleg','votos_legenda']),
            'total_votes'        => $this->intOf($p, ['t','tvap','tot_votos']),
            'sections_total'     => $this->intOf($p, ['s','tsec','secoes_totalizar']),
            'sections_processed' => $this->intOf($p, ['st','tsecf','secoes_totalizadas']),
            'percent_processed'  => $this->floatOf($p, ['pst','psec','percent_apurado']),
            'percent_attended'   => $this->floatOf($p, ['pc','pcomp','percent_comparecimento']),
            'snapshot_at'        => $this->dateOf($p, ['dg','dh','data_geracao','horario_atualizacao']),
        ];
    }

    /** Lista de candidatos retornada pelo endpoint -cand. */
    public function parseCandidates(array $p): array
    {
        $list = $p['cand'] ?? $p['candidatos'] ?? $p['c'] ?? [];
        $out  = [];
        foreach ($list as $c) {
            $out[] = [
                'tse_code'    => (string) ($c['sqcand'] ?? $c['sq']  ?? $c['cod'] ?? ''),
                'number'      => (string) ($c['n']      ?? $c['num'] ?? ''),
                'legal_name'  =>            ($c['nm']    ?? $c['nome']?? null),
                'ballot_name' =>            ($c['nmu']   ?? $c['nome_urna'] ?? $c['nm'] ?? null),
                'party_number'=> (string) ($c['np']     ?? $c['part']?? ''),
                'party_abbr'  =>            ($c['psg']   ?? $c['party_sigla'] ?? null),
                'gender'      => $this->genderOf($c['st_genero'] ?? $c['gen'] ?? null),
                'status_raw'  =>            ($c['st']    ?? $c['status'] ?? null),
                'is_elected'  => (bool) ($c['e'] ?? $c['eleito'] ?? false),
                'photo_url'   =>            ($c['url_foto'] ?? null),
                'votes'       => $this->intOf($c, ['vap','votos','v']),
                'percent'     => $this->floatOf($c, ['pvap','percent']),
            ];
        }
        return $out;
    }

    /** Lista de partidos retornada pelos -p ou cabecalho. */
    public function parseParties(array $p): array
    {
        $list = $p['par'] ?? $p['partidos'] ?? [];
        $out  = [];
        foreach ($list as $row) {
            $out[] = [
                'number'       => (string) ($row['n']   ?? $row['num']  ?? ''),
                'abbreviation' =>            ($row['sg']  ?? $row['sigla']?? ''),
                'name'         =>            ($row['nm']  ?? $row['nome'] ?? ''),
                'votes'        => $this->intOf($row, ['vap','votos']),
                'percent'      => $this->floatOf($row, ['pvap','percent']),
            ];
        }
        return $out;
    }

    /** Lista de UFs no índice. */
    public function parseStates(array $p): array
    {
        $list = $p['abr'] ?? $p['ufs'] ?? $p['estados'] ?? [];
        $out  = [];
        foreach ($list as $row) {
            $out[] = [
                'uf'      => strtoupper((string)($row['cd'] ?? $row['uf'] ?? '')),
                'name'    => $row['ds'] ?? $row['nome'] ?? null,
                'tse_code'=> (string)($row['cd'] ?? ''),
            ];
        }
        return $out;
    }

    /** Lista de municípios. */
    public function parseCities(array $p): array
    {
        $list = $p['mu'] ?? $p['municipios'] ?? [];
        $out  = [];
        foreach ($list as $row) {
            $out[] = [
                'tse_code'  => (string) ($row['cd'] ?? $row['cod_mun'] ?? ''),
                'name'      =>            ($row['nm']?? $row['nome']    ?? null),
                'is_capital'=> (bool)     ($row['cap']?? false),
            ];
        }
        return $out;
    }

    private function intOf(array $p, array $keys): int
    {
        foreach ($keys as $k) {
            if (isset($p[$k])) {
                $v = $p[$k];
                if (is_string($v)) $v = preg_replace('/[^\d-]/', '', $v);
                return (int) $v;
            }
        }
        return 0;
    }

    private function floatOf(array $p, array $keys): float
    {
        foreach ($keys as $k) {
            if (isset($p[$k])) {
                $v = $p[$k];
                if (is_string($v)) $v = str_replace(',', '.', $v);
                return (float) $v;
            }
        }
        return 0.0;
    }

    private function dateOf(array $p, array $keys): ?string
    {
        foreach ($keys as $k) {
            if (!empty($p[$k])) {
                // formatos comuns: "DD/MM/YYYY HH:MM:SS"
                $v = $p[$k];
                $ts = strtotime(str_replace('/', '-', $v));
                return $ts ? date('Y-m-d H:i:s', $ts) : (string)$v;
            }
        }
        return null;
    }

    private function genderOf($v): ?string
    {
        if (!$v) return null;
        $v = strtoupper(substr((string)$v, 0, 1));
        return in_array($v, ['M','F'], true) ? $v : null;
    }
}
