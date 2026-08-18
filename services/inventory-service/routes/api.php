<?php

declare(strict_types=1);

use App\Http\Controllers\InventoryController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\AuthenticateViaAuthService;
use App\Http\Middleware\RequireAdminRole;
use Illuminate\Support\Facades\Route;

Route::middleware([
    AssignCorrelationId::class,
    AuthenticateViaAuthService::class,
    RequireAdminRole::class,
])->prefix('inventory')->group(function (): void {
    Route::get('/products/{sku}', [InventoryController::class, 'productStock']);
    Route::get('/warehouses', [InventoryController::class, 'warehouses']);
    Route::post('/adjustments', [InventoryController::class, 'adjust']);
});
