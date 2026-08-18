<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\IndexController;
use Illuminate\Support\Facades\Route;

Route::post('/index/products', [IndexController::class, 'bulkIndex']);
Route::delete('/index/products/{id}', [IndexController::class, 'delete']);
Route::post('/events/consume', [IndexController::class, 'consumeEvent']);
