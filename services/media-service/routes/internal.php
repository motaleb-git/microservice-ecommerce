<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\MediaController;
use Illuminate\Support\Facades\Route;

Route::post('/media/upload', [MediaController::class, 'upload']);
Route::get('/media/{id}', [MediaController::class, 'show']);
Route::post('/events/consume', [MediaController::class, 'consumeEvent']);
