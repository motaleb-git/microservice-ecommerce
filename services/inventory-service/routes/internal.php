<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\StockController;
use Illuminate\Support\Facades\Route;

Route::get('/stock/check', [StockController::class, 'check']);
Route::post('/stock/reserve', [StockController::class, 'reserve']);
Route::post('/stock/release', [StockController::class, 'release']);
Route::post('/stock/deduct', [StockController::class, 'deduct']);
Route::post('/stock/transfer', [StockController::class, 'transfer']);
