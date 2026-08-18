<?php

declare(strict_types=1);

use App\Http\Controllers\ReviewController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\AuthenticateViaAuthService;
use App\Http\Middleware\RequireAdminRole;
use Illuminate\Support\Facades\Route;

Route::middleware([AssignCorrelationId::class])->group(function (): void {
    Route::get('/reviews/products/{product_id}', [ReviewController::class, 'productReviews']);

    Route::middleware([AuthenticateViaAuthService::class])->group(function (): void {
        Route::post('/reviews', [ReviewController::class, 'store']);
        Route::put('/reviews/{id}', [ReviewController::class, 'update']);
        Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);
        Route::post('/reviews/{id}/helpful', [ReviewController::class, 'helpful']);
        Route::post('/reviews/{id}/report', [ReviewController::class, 'report']);

        Route::middleware([RequireAdminRole::class])->group(function (): void {
            Route::get('/reviews', [ReviewController::class, 'index']);
            Route::patch('/reviews/{id}/moderate', [ReviewController::class, 'moderate']);
        });
    });
});
