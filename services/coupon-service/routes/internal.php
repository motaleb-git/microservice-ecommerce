<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\CouponController;
use Illuminate\Support\Facades\Route;

Route::post('/coupons/validate', [CouponController::class, 'validateCoupon']);
Route::post('/coupons/{id}/apply', [CouponController::class, 'apply']);
Route::post('/coupons/{id}/release', [CouponController::class, 'release']);
