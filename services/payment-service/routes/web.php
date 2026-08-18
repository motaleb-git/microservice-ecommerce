<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use App\Http\Controllers\WebhookController;
use App\Http\Middleware\AssignCorrelationId;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)
    ->middleware(AssignCorrelationId::class);

Route::middleware([AssignCorrelationId::class])->prefix('webhooks')->group(function (): void {
    Route::post('/stripe', [WebhookController::class, 'stripe']);
    Route::post('/paypal', [WebhookController::class, 'paypal']);
    Route::post('/sslcommerz', [WebhookController::class, 'sslcommerz']);
});

Route::redirect('/', '/api/v1/payments/history');
