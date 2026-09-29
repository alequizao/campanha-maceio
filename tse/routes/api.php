<?php

use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\CandidateController;
use App\Http\Controllers\Api\ElectionController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\GeographyController;
use App\Http\Controllers\Api\PartyController;
use App\Http\Controllers\Api\ResultsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (prefixadas em /api)
|--------------------------------------------------------------------------
*/

Route::middleware(['throttle:120,1'])->group(function () {

    Route::get('/health', fn() => response()->json(['ok' => true, 'time' => now()]));

    // Eleições
    Route::get('/elections',          [ElectionController::class, 'index']);
    Route::get('/elections/{id}',     [ElectionController::class, 'show']);

    // Geografia
    Route::get('/states',             [GeographyController::class, 'states']);
    Route::get('/states/{id}',        [GeographyController::class, 'showState']);
    Route::get('/cities',             [GeographyController::class, 'cities']);
    Route::get('/cities/{id}',        [GeographyController::class, 'showCity']);
    Route::get('/zones',              [GeographyController::class, 'zones']);
    Route::get('/sections',           [GeographyController::class, 'sections']);
    Route::get('/sections/{id}',      [GeographyController::class, 'showSection']);

    // Candidatos / Partidos
    Route::get('/candidates',         [CandidateController::class, 'index']);
    Route::get('/candidates/{id}',    [CandidateController::class, 'show']);
    Route::get('/parties',            [PartyController::class,    'index']);
    Route::get('/parties/{id}',       [PartyController::class,    'show']);

    // Resultados (votos, ranking, analytics)
    Route::get('/results',            [ResultsController::class, 'index']);
    Route::get('/ranking',            [ResultsController::class, 'ranking']);
    Route::get('/analytics',          [ResultsController::class, 'analytics']);

    // Exportação
    Route::get('/export/candidates',  [ExportController::class, 'candidates']);

    // Auditoria
    Route::get('/audits',             [AuditController::class, 'index']);
    Route::get('/audits/logs',        [AuditController::class, 'logs']);
});

// Atalhos compatíveis com a estrutura sugerida
Route::get('/cities/{id}/results', function (int $id) {
    request()->merge(['scope' => 'city', 'city_id' => $id]);
    return app(ResultsController::class)->index(request());
});
