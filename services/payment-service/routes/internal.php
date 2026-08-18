<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\PaymentController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/create', [PaymentController::class, 'create']);
Route::post('/payments/refund', [PaymentController::class, 'refund']);
Route::get('/payments/{id}', [PaymentController::class, 'show']);
