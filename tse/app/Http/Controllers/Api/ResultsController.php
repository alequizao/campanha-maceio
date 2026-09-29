<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Office;
use App\Models\VoteTotal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ResultsController extends Controller
{
    /**
     * GET /api/results?scope=federal|state|city&office=1&state_id=&city_id=&election_id=
     * Retorna agregado + ranking de candidatos.
     */
    public function index(Request $r)
    {
        $scope     = $r->input('scope', 'federal');
        $officeCd  = $r->input('office', '1');     // 1 = Presidente
        $stateId   = $r->integer('state_id');
        $cityId    = $r->integer('city_id');
        $eleId     = $r->integer('election_id');

        $office = Office::where('tse_code', $officeCd)->firstOrFail();

        $cacheKey = "results:{$eleId}:{$scope}:{$office->id}:{$stateId}:{$cityId}";

        $payload = Cache::remember($cacheKey, 5, function () use ($scope, $office, $stateId, $cityId, $eleId) {
            $base = VoteTotal::query()
                ->where('office_id', $office->id)
                ->where('scope', $scope);
            if ($eleId)   $base->where('election_id', $eleId);
            if ($stateId) $base->where('state_id', $stateId);
            if ($cityId)  $base->where('city_id', $cityId);

            $aggregate = (clone $base)->whereNull('candidate_id')->latest('snapshot_at')->first();

            $candidates = (clone $base)->whereNotNull('candidate_id')
                ->with(['candidate:id,number,ballot_name,photo_url,party_id,is_elected',
                        'candidate.party:id,number,abbreviation,color'])
                ->orderByDesc('nominal_votes')
                ->limit(200)
                ->get(['candidate_id','nominal_votes','percent_processed','snapshot_at','office_id','state_id','city_id','election_id']);

            return [
                'office'      => ['code' => $office->tse_code, 'name' => $office->name, 'scope' => $office->scope],
                'aggregate'   => $aggregate,
                'candidates'  => $candidates,
                'updated_at'  => optional($aggregate)->snapshot_at,
            ];
        });

        return response()->json($payload);
    }

    /** GET /api/ranking?office=&scope=&limit=20 */
    public function ranking(Request $r)
    {
        $officeCd = $r->input('office', '1');
        $scope    = $r->input('scope', 'federal');
        $stateId  = $r->integer('state_id');
        $cityId   = $r->integer('city_id');
        $limit    = min(100, max(5, $r->integer('limit', 20)));

        $office = Office::where('tse_code', $officeCd)->firstOrFail();

        $q = VoteTotal::query()
            ->where('office_id', $office->id)
            ->where('scope', $scope)
            ->whereNotNull('candidate_id')
            ->with(['candidate:id,number,ballot_name,photo_url,party_id,is_elected',
                    'candidate.party:id,number,abbreviation,color']);

        if ($stateId) $q->where('state_id', $stateId);
        if ($cityId)  $q->where('city_id',  $cityId);

        return response()->json(
            $q->orderByDesc('nominal_votes')->limit($limit)->get()
        );
    }

    /** GET /api/analytics?election_id= */
    public function analytics(Request $r)
    {
        $eleId = $r->integer('election_id');
        $cacheKey = "analytics:{$eleId}";

        return Cache::remember($cacheKey, 30, function () use ($eleId) {
            $q = VoteTotal::query()->whereNull('candidate_id');
            if ($eleId) $q->where('election_id', $eleId);

            $national = (clone $q)->where('scope','federal')->latest('snapshot_at')->first();

            $perState = (clone $q)->where('scope','state')
                ->select('state_id', 'office_id')
                ->selectRaw('SUM(total_votes) as total_votes')
                ->selectRaw('AVG(percent_processed) as avg_processed')
                ->groupBy('state_id','office_id')
                ->get();

            return [
                'national' => $national,
                'states'   => $perState,
                'cached_at'=> now()->toIso8601String(),
            ];
        });
    }
}
