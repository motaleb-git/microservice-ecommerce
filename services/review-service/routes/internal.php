<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/reviews/products/{product_id}/summary', [ReviewController::class, 'summary']);
Route::post('/reviews/verify-purchase', [ReviewController::class, 'verifyPurchase']);
