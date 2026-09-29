<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use Illuminate\Http\Request;

class CandidateController extends Controller
{
    public function index(Request $r)
    {
        $q = Candidate::query()
            ->with(['party:id,number,abbreviation,name','office:id,name,scope','state:id,uf'])
            ->select(['id','election_id','office_id','party_id','state_id','city_id',
                      'number','legal_name','ballot_name','photo_url','is_elected','status']);

        if ($electionId = $r->integer('election_id')) $q->where('election_id', $electionId);
        if ($office     = $r->input('office'))        $q->whereHas('office', fn($x) => $x->where('tse_code', $office));
        if ($state      = $r->integer('state_id'))    $q->where('state_id', $state);
        if ($city       = $r->integer('city_id'))     $q->where('city_id', $city);
        if ($party      = $r->input('party'))         $q->whereHas('party', fn($x) => $x->where('number', $party)->orWhere('abbreviation', $party));
        if ($search     = trim((string) $r->input('q', ''))) {
            $q->where(function ($w) use ($search) {
                $w->where('ballot_name', 'like', "%{$search}%")
                  ->orWhere('legal_name', 'like', "%{$search}%")
                  ->orWhere('number', $search);
            });
        }

        if ($r->boolean('elected')) $q->where('is_elected', true);

        $sort = $r->input('sort', 'ballot_name');
        $dir  = strtolower($r->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowedSorts = ['ballot_name','number','is_elected','id'];
        $q->orderBy(in_array($sort, $allowedSorts) ? $sort : 'ballot_name', $dir);

        return response()->json($q->paginate($r->integer('per_page', 30)));
    }

    public function show(int $id)
    {
        $c = Candidate::with([
            'party','office','state','city','coalition','election',
            'totals' => fn($x) => $x->latest('snapshot_at')->limit(50),
        ])->findOrFail($id);
        return response()->json($c);
    }
}
