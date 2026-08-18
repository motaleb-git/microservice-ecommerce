<?php

declare(strict_types=1);

use App\Http\Controllers\CouponController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\AuthenticateViaAuthService;
use App\Http\Middleware\RequireAdminRole;
use Illuminate\Support\Facades\Route;

Route::middleware([AssignCorrelationId::class])->group(function (): void {
    Route::post('/coupons/validate', [CouponController::class, 'validateCoupon']);

    Route::middleware([AuthenticateViaAuthService::class, RequireAdminRole::class])->group(function (): void {
        Route::get('/coupons', [CouponController::class, 'index']);
        Route::get('/coupons/{code}', [CouponController::class, 'show']);
        Route::post('/coupons', [CouponController::class, 'store']);
        Route::put('/coupons/{id}', [CouponController::class, 'update']);
        Route::delete('/coupons/{id}', [CouponController::class, 'destroy']);
    });
});
