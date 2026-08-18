<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\ProductCreated;
use App\Events\ProductDeleted;
use App\Events\ProductUpdated;
use App\Listeners\LogCatalogEventPayload;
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
        Event::listen(ProductCreated::class, [LogCatalogEventPayload::class, 'handleProductCreated']);
        Event::listen(ProductUpdated::class, [LogCatalogEventPayload::class, 'handleProductUpdated']);
        Event::listen(ProductDeleted::class, [LogCatalogEventPayload::class, 'handleProductDeleted']);
    }
}
