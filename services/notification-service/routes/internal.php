<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\NotificationController;
use Illuminate\Support\Facades\Route;

Route::post('/notifications/send', [NotificationController::class, 'send']);
Route::post('/events/consume', [NotificationController::class, 'consumeEvent']);
