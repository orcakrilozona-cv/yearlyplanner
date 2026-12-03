<?php

declare(strict_types=1);

use App\Http\Controllers\PlannerController;
use App\Http\Controllers\PresetApiController;
use App\Http\Middleware\LimitPdfConcurrency;
use App\Http\Middleware\LimitPdfRequestBody;
use App\Http\Middleware\PreventRequestBodyLogging;
use Illuminate\Support\Facades\Route;

Route::get('/', [PlannerController::class, 'index'])->name('planner.index');
Route::post('/export/pdf', [PlannerController::class, 'export'])
    ->middleware([
        PreventRequestBodyLogging::class,
        'throttle:planner-export',
        LimitPdfRequestBody::class,
        LimitPdfConcurrency::class,
    ])
    ->name('planner.export');

Route::get('/api/presets/holidays/{code}/{year?}', [PresetApiController::class, 'holidays'])
    ->middleware('throttle:holiday-presets')
    ->where([
        'code' => '[a-zA-Z0-9_-]+',
        'year' => '19[0-9]{2}|20[0-9]{2}|21[0-9]{2}|2200',
    ])
    ->name('api.presets.holidays');
