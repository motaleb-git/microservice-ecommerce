<?php

declare(strict_types=1);

use App\Http\Controllers\AddressController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\AuthenticateViaAuthService;
use Illuminate\Support\Facades\Route;

Route::middleware([
    AssignCorrelationId::class,
    AuthenticateViaAuthService::class,
])->prefix('users')->group(function (): void {
    Route::get('/me', [ProfileController::class, 'show']);
    Route::put('/me', [ProfileController::class, 'update']);
    Route::post('/me/avatar', [ProfileController::class, 'updateAvatar']);

    Route::get('/me/addresses', [AddressController::class, 'index']);
    Route::post('/me/addresses', [AddressController::class, 'store']);
    Route::put('/me/addresses/{id}', [AddressController::class, 'update']);
    Route::delete('/me/addresses/{id}', [AddressController::class, 'destroy']);

    Route::get('/me/preferences', [PreferenceController::class, 'show']);
    Route::put('/me/preferences', [PreferenceController::class, 'update']);
});
