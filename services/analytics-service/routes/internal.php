<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\EventController;
use Illuminate\Support\Facades\Route;

Route::post('/events/consume', [EventController::class, 'consume']);
