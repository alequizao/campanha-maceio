<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Audit;
use App\Models\Party;
use Illuminate\Http\Request;

class PartyController extends Controller
{
    public function index(Request $r)
    {
        $q = Party::query();
        if ($s = $r->input('q')) {
            $q->where('abbreviation','like',"%{$s}%")->orWhere('name','like',"%{$s}%");
        }
        return response()->json($q->orderBy('abbreviation')->paginate($r->integer('per_page', 50)));
    }

    public function show(int $id)
    {
        return response()->json(Party::with(['federations'])->findOrFail($id));
    }
}
