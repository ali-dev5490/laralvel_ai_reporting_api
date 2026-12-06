<?php

declare(strict_types=1);

use AliDev\AiReports\Http\Controllers\AdminRuleController;
use AliDev\AiReports\Http\Controllers\GraphQlController;
use AliDev\AiReports\Http\Controllers\QueryController;
use AliDev\AiReports\Http\Controllers\ReportController;
use AliDev\AiReports\Http\Controllers\ScheduleController;
use AliDev\AiReports\Http\Controllers\SchemaController;
use Illuminate\Support\Facades\Route;

$prefix = config('ai-reports.routes.prefix', 'api/ai-reports');
$middleware = config('ai-reports.routes.middleware', ['api']);

Route::prefix($prefix)->middleware($middleware)->group(function (): void {
    Route::post('/query', QueryController::class)->name('ai-reports.query');
    Route::get('/schema', SchemaController::class)->name('ai-reports.schema');
    Route::get('/{id}', [ReportController::class, 'show'])->whereUuid('id');
    Route::post('/{id}/rerun', [ReportController::class, 'rerun'])->whereUuid('id');

    Route::prefix('admin')->group(function (): void {
        Route::get('/rules', [AdminRuleController::class, 'index']);
        Route::post('/rules', [AdminRuleController::class, 'store']);
        Route::put('/rules/{id}', [AdminRuleController::class, 'update']);
        Route::delete('/rules/{id}', [AdminRuleController::class, 'destroy']);
    });

    Route::get('/schedules/list', [ScheduleController::class, 'index']);
    Route::post('/schedules', [ScheduleController::class, 'store']);
    Route::put('/schedules/{id}', [ScheduleController::class, 'update']);
    Route::delete('/schedules/{id}', [ScheduleController::class, 'destroy']);
    Route::get('/schedules/{id}/deliveries', [ScheduleController::class, 'deliveries']);
});

$graphqlPath = config('ai-reports.routes.graphql_path', '/graphql/ai-reports');
$graphqlMiddleware = config('ai-reports.routes.graphql_middleware', $middleware);

Route::post($graphqlPath, GraphQlController::class)
    ->middleware($graphqlMiddleware)
    ->name('ai-reports.graphql');

Route::get('/ai-reports/download/{report}', function (string $report) {
    return response()->json(['message' => 'Signed download placeholder', 'report' => $report]);
})->middleware('signed')->name('ai-reports.download');
