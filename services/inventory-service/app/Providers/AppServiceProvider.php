<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\LowStockAlert;
use App\Events\StockDeducted;
use App\Events\StockReleased;
use App\Events\StockReserved;
use App\Listeners\LogInventoryEventPayload;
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
        Event::listen(StockReserved::class, [LogInventoryEventPayload::class, 'handleStockReserved']);
        Event::listen(StockReleased::class, [LogInventoryEventPayload::class, 'handleStockReleased']);
        Event::listen(StockDeducted::class, [LogInventoryEventPayload::class, 'handleStockDeducted']);
        Event::listen(LowStockAlert::class, [LogInventoryEventPayload::class, 'handleLowStockAlert']);
    }
}
