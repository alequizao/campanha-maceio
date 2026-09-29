<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Audit;
use App\Models\CollectionLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $r)
    {
        return response()->json(
            Audit::query()->latest()->paginate($r->integer('per_page', 50))
        );
    }

    public function logs(Request $r)
    {
        $q = CollectionLog::query();
        if ($r->has('success')) $q->where('success', $r->boolean('success'));
        if ($scope = $r->input('scope')) $q->where('scope', $scope);
        return response()->json(
            $q->latest('processed_at')->paginate($r->integer('per_page', 100))
        );
    }
}
