<?php

declare(strict_types=1);

use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\AuthenticateViaAuthService;
use App\Http\Middleware\RequireAdminRole;
use Illuminate\Support\Facades\Route;

Route::middleware([AssignCorrelationId::class])->group(function (): void {
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    Route::get('/brands', [BrandController::class, 'index']);

    Route::middleware([
        AuthenticateViaAuthService::class,
        RequireAdminRole::class,
    ])->group(function (): void {
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{id}', [ProductController::class, 'update']);
        Route::delete('/products/{id}', [ProductController::class, 'destroy']);

        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{id}', [CategoryController::class, 'update']);
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

        Route::post('/brands', [BrandController::class, 'store']);
        Route::put('/brands/{id}', [BrandController::class, 'update']);
        Route::delete('/brands/{id}', [BrandController::class, 'destroy']);
        Route::get('/brands/{id}', [BrandController::class, 'show']);
    });
});
