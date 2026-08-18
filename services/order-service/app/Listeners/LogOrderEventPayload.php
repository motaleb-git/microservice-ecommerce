<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\OrderCancelled;
use App\Events\OrderCreated;
use App\Messaging\DomainEventPublisher;

final class LogOrderEventPayload
{
    public function __construct(
        private readonly DomainEventPublisher $publisher,
    ) {}

    public function handleOrderCreated(OrderCreated $event): void
    {
        $order = $event->order->loadMissing('items');

        $this->publisher->publish('OrderCreated', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'user_id' => $order->user_id,
            'status' => $order->status,
            'subtotal' => (float) $order->subtotal,
            'discount' => (float) $order->discount,
            'tax' => (float) $order->tax,
            'shipping_cost' => (float) $order->shipping_cost,
            'total' => (float) $order->total,
            'currency' => $order->currency,
            'coupon_code' => $order->coupon_code,
            'items' => $order->items->map(fn ($item): array => [
                'product_id' => $item->product_id,
                'variant_id' => $item->variant_id,
                'sku' => $item->sku,
                'name' => $item->name,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
            ])->all(),
            'shipping_address' => $order->shipping_address,
            'billing_address' => $order->billing_address,
        ]);
    }

    public function handleOrderCancelled(OrderCancelled $event): void
    {
        $this->publisher->publish('OrderCancelled', [
            'order_id' => $event->order->id,
            'order_number' => $event->order->order_number,
            'user_id' => $event->order->user_id,
            'reason' => $event->reason,
            'cancelled_by' => $event->cancelledBy,
        ]);
    }
}
