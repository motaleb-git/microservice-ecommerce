<?php

declare(strict_types=1);

use App\Http\Controllers\GatewayController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\AuthenticateGateway;
use App\Http\Middleware\GatewayRateLimit;
use App\Http\Middleware\LogHttpRequest;
use App\Http\Middleware\RecordHttpMetrics;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Support\Facades\Route;

Route::middleware([
    AssignCorrelationId::class,
    SecurityHeaders::class,
    LogHttpRequest::class,
    RecordHttpMetrics::class,
    GatewayRateLimit::class,
])->group(function (): void {
    Route::get('/', [GatewayController::class, 'info']);

    Route::any('{path}', [GatewayController::class, 'proxy'])
        ->where('path', '.*')
        ->middleware(AuthenticateGateway::class);
});
