<?php

declare(strict_types=1);

use App\Http\Controllers\OrderController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\AuthenticateViaAuthService;
use App\Http\Middleware\RequireIdempotencyKey;
use Illuminate\Support\Facades\Route;

Route::middleware([
    AssignCorrelationId::class,
    AuthenticateViaAuthService::class,
])->group(function (): void {
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::get('/orders/{id}/timeline', [OrderController::class, 'timeline']);
    Route::get('/orders/{id}/invoice', [OrderController::class, 'invoice']);
    Route::get('/orders/{id}/tracking', [OrderController::class, 'tracking']);
    Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel']);
    Route::post('/orders/{id}/return', [OrderController::class, 'requestReturn']);

    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware(RequireIdempotencyKey::class);
});
