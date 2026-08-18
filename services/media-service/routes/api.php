<?php

declare(strict_types=1);

use App\Http\Controllers\MediaController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\AuthenticateViaAuthService;
use Illuminate\Support\Facades\Route;

Route::middleware([AssignCorrelationId::class, AuthenticateViaAuthService::class])->group(function (): void {
    Route::post('/media/upload', [MediaController::class, 'store']);
    Route::post('/media/upload/multiple', [MediaController::class, 'storeMultiple']);
    Route::get('/media/{id}', [MediaController::class, 'show']);
    Route::get('/media/{id}/url', [MediaController::class, 'url']);
    Route::delete('/media/{id}', [MediaController::class, 'destroy']);
});
