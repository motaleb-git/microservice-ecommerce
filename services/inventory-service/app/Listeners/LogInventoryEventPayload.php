<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\LowStockAlert;
use App\Events\StockDeducted;
use App\Events\StockReleased;
use App\Events\StockReserved;
use App\Messaging\DomainEventPublisher;

final class LogInventoryEventPayload
{
    public function __construct(
        private readonly DomainEventPublisher $publisher,
    ) {}

    public function handleStockReserved(StockReserved $event): void
    {
        $this->publisher->publish('StockReserved', [
            'reservation_id' => $event->reservation->id,
            'order_id' => $event->reservation->order_id,
            'items' => $event->reservation->items->map(fn ($item): array => [
                'sku' => $item->sku,
                'quantity' => $item->quantity,
                'warehouse_id' => $item->warehouse_id,
            ])->all(),
        ]);
    }

    public function handleStockReleased(StockReleased $event): void
    {
        $this->publisher->publish('StockReleased', [
            'reservation_id' => $event->reservationId,
            'order_id' => $event->orderId,
            'reason' => $event->reason,
        ]);
    }

    public function handleStockDeducted(StockDeducted $event): void
    {
        $this->publisher->publish('StockDeducted', [
            'order_id' => $event->orderId,
            'reservation_id' => $event->reservationId,
            'items' => $event->items,
        ]);
    }

    public function handleLowStockAlert(LowStockAlert $event): void
    {
        $this->publisher->publish('LowStockAlert', [
            'sku' => $event->sku,
            'product_id' => $event->productId,
            'warehouse_id' => $event->warehouseId,
            'current_quantity' => $event->currentQuantity,
            'threshold' => $event->threshold,
        ]);
    }
}
