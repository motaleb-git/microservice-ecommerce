<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\TokenValidationController;
use App\Http\Controllers\Internal\UserAuthorizationController;
use Illuminate\Support\Facades\Route;

Route::post('/tokens/validate', TokenValidationController::class);
Route::get('/users/{id}/roles', [UserAuthorizationController::class, 'roles']);
Route::get('/users/{id}/permissions', [UserAuthorizationController::class, 'permissions']);
