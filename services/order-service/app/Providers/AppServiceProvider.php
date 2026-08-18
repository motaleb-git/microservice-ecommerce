<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\OrderCancelled;
use App\Events\OrderCreated;
use App\Listeners\LogOrderEventPayload;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(OrderCreated::class, [LogOrderEventPayload::class, 'handleOrderCreated']);
        Event::listen(OrderCancelled::class, [LogOrderEventPayload::class, 'handleOrderCancelled']);
    }
}
