<?php

declare(strict_types=1);

use App\Http\Controllers\NotificationController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\AuthenticateViaAuthService;
use Illuminate\Support\Facades\Route;

Route::middleware([
    AssignCorrelationId::class,
    AuthenticateViaAuthService::class,
])->group(function (): void {
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
});
