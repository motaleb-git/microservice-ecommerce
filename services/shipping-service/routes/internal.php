<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\ShipmentController;
use Illuminate\Support\Facades\Route;

Route::post('/shipments/create', [ShipmentController::class, 'create']);
Route::patch('/shipments/{id}/status', [ShipmentController::class, 'updateStatus']);
Route::get('/shipments/{id}', [ShipmentController::class, 'show']);
Route::get('/rates/calculate', [ShipmentController::class, 'calculateRates']);
Route::post('/rates/calculate', [ShipmentController::class, 'calculateRates']);
