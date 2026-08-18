<?php

declare(strict_types=1);

use App\Http\Controllers\ShippingController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\AuthenticateViaAuthService;
use Illuminate\Support\Facades\Route;

Route::middleware([AssignCorrelationId::class])->group(function (): void {
    Route::get('/shipping/methods', [ShippingController::class, 'methods']);
    Route::post('/shipping/rates', [ShippingController::class, 'rates']);

    Route::middleware([AuthenticateViaAuthService::class])->group(function (): void {
        Route::get('/shipping/shipments/{id}', [ShippingController::class, 'showShipment']);
        Route::get('/shipping/shipments/{id}/tracking', [ShippingController::class, 'tracking']);
    });
});
