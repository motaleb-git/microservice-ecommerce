<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\CartController;
use Illuminate\Support\Facades\Route;

Route::get('/carts/{id}', [CartController::class, 'show']);
Route::post('/carts/{id}/checkout', [CartController::class, 'checkout']);
