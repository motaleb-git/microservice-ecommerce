<?php

declare(strict_types=1);

use App\Http\Controllers\PaymentController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\AuthenticateViaAuthService;
use App\Http\Middleware\RequireIdempotencyKey;
use Illuminate\Support\Facades\Route;

Route::middleware([
    AssignCorrelationId::class,
    AuthenticateViaAuthService::class,
])->group(function (): void {
    Route::get('/payments/history', [PaymentController::class, 'history']);
    Route::get('/payments/{id}', [PaymentController::class, 'show']);
    Route::post('/payments/{id}/verify', [PaymentController::class, 'verify']);

    Route::post('/payments', [PaymentController::class, 'store'])
        ->middleware(RequireIdempotencyKey::class);
});
