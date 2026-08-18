<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/products/bulk', [ProductController::class, 'bulk']);
Route::get('/products/{id}/price', [ProductController::class, 'price']);
Route::get('/products/{id}', [ProductController::class, 'show']);
