<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/users/provision', [UserController::class, 'provision']);
Route::get('/users/{authUserId}', [UserController::class, 'show']);
Route::get('/users/{authUserId}/addresses/default', [UserController::class, 'defaultShippingAddress']);
