<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Election;
use Illuminate\Http\Request;

class ElectionController extends Controller
{
    public function index(Request $r)
    {
        $q = Election::query();
        if ($r->boolean('active')) $q->active();
        if ($year = $r->integer('year')) $q->where('year', $year);

        return response()->json(
            $q->orderByDesc('year')->paginate($r->integer('per_page', 25))
        );
    }

    public function show(int $id)
    {
        $e = Election::with('rounds')->findOrFail($id);
        return response()->json($e);
    }
}
