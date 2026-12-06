<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Workbench\App\Http\Controllers\DemoController;

Route::get('/', fn () => redirect('/reports/sales-overview'));
Route::get('/reports/{slug}', [DemoController::class, 'report']);
Route::get('/schema', [DemoController::class, 'schema']);
Route::get('/rules', [DemoController::class, 'rules']);
Route::get('/schedules', [DemoController::class, 'schedules']);
Route::get('/security', [DemoController::class, 'security']);
Route::get('/email', [DemoController::class, 'email']);
