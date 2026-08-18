<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\OrderDelivered;
use App\Events\OrderShipped;
use App\Events\ShipmentCreated;
use App\Listeners\LogShippingEventPayload;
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
        Event::listen(ShipmentCreated::class, [LogShippingEventPayload::class, 'handleShipmentCreated']);
        Event::listen(OrderShipped::class, [LogShippingEventPayload::class, 'handleOrderShipped']);
        Event::listen(OrderDelivered::class, [LogShippingEventPayload::class, 'handleOrderDelivered']);
    }
}
