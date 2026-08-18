<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\OrderDelivered;
use App\Events\OrderShipped;
use App\Events\ShipmentCreated;
use App\Messaging\DomainEventPublisher;

final class LogShippingEventPayload
{
    public function __construct(
        private readonly DomainEventPublisher $publisher,
    ) {}

    public function handleShipmentCreated(ShipmentCreated $event): void
    {
        $shipment = $event->shipment->loadMissing('method');

        $this->publisher->publish('ShipmentCreated', [
            'shipment_id' => $shipment->id,
            'order_id' => $shipment->order_id,
            'shipping_method' => $shipment->method?->code,
            'carrier' => $shipment->carrier,
            'estimated_delivery' => $shipment->estimated_delivery?->toIso8601String(),
        ]);
    }

    public function handleOrderShipped(OrderShipped $event): void
    {
        $shipment = $event->shipment;

        $this->publisher->publish('OrderShipped', [
            'order_id' => $shipment->order_id,
            'order_number' => $event->orderNumber,
            'shipment_id' => $shipment->id,
            'tracking_number' => $shipment->tracking_number,
            'carrier' => $shipment->carrier,
            'shipped_at' => $shipment->shipped_at?->toIso8601String(),
        ]);
    }

    public function handleOrderDelivered(OrderDelivered $event): void
    {
        $shipment = $event->shipment;

        $this->publisher->publish('OrderDelivered', [
            'order_id' => $shipment->order_id,
            'order_number' => $event->orderNumber,
            'shipment_id' => $shipment->id,
            'delivered_at' => $shipment->delivered_at?->toIso8601String(),
        ]);
    }
}
