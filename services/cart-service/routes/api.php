<?php

declare(strict_types=1);

use App\Http\Controllers\CartController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\ResolveCartIdentity;
use Illuminate\Support\Facades\Route;

Route::middleware([
    AssignCorrelationId::class,
    ResolveCartIdentity::class,
])->prefix('cart')->group(function (): void {
    Route::get('/', [CartController::class, 'show']);
    Route::post('/items', [CartController::class, 'addItem']);
    Route::put('/items/{id}', [CartController::class, 'updateItem']);
    Route::delete('/items/{id}', [CartController::class, 'removeItem']);
    Route::delete('/', [CartController::class, 'clear']);
    Route::post('/coupon', [CartController::class, 'applyCoupon']);
    Route::delete('/coupon', [CartController::class, 'removeCoupon']);
    Route::post('/merge', [CartController::class, 'merge']);
});
