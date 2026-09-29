<?php

namespace App\Http\Controllers\Api;

use App\Exports\CandidatesExport;
use App\Http\Controllers\Controller;
use App\Models\Candidate;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function candidates(Request $r)
    {
        $format = strtolower($r->input('format', 'csv'));
        $query  = Candidate::with(['party','office','state','city'])
            ->when($r->integer('election_id'), fn($q,$v)=>$q->where('election_id',$v))
            ->when($r->integer('state_id'),    fn($q,$v)=>$q->where('state_id',$v))
            ->when($r->input('office'),        fn($q,$v)=>$q->whereHas('office', fn($x)=>$x->where('tse_code',$v)));

        $filename = 'candidatos-'.date('Ymd-His');

        if ($format === 'json') {
            return response()->json($query->limit(50000)->get())
                ->header('Content-Disposition', "attachment; filename={$filename}.json");
        }

        if ($format === 'xlsx') {
            return Excel::download(new CandidatesExport($query), "{$filename}.xlsx");
        }

        // CSV streaming
        return new StreamedResponse(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id','numero','nome_urna','nome_completo','partido','cargo','uf','cidade','eleito']);
            $query->orderBy('id')->chunk(2000, function ($rows) use ($out) {
                foreach ($rows as $c) {
                    fputcsv($out, [
                        $c->id, $c->number, $c->ballot_name, $c->legal_name,
                        optional($c->party)->abbreviation,
                        optional($c->office)->name,
                        optional($c->state)->uf,
                        optional($c->city)->name,
                        $c->is_elected ? 'sim' : 'não',
                    ]);
                }
            });
            fclose($out);
        }, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename={$filename}.csv",
        ]);
    }
}
