<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use App\Http\Controllers\MetricsController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Support\Facades\Route;

Route::get('/metrics', MetricsController::class);

Route::get('/health', HealthController::class)
    ->middleware([
        AssignCorrelationId::class,
        SecurityHeaders::class,
    ]);

Route::redirect('/', '/api/v1');
