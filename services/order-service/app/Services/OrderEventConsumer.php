<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\ProcessedEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class OrderEventConsumer
{
    public function __construct(
        private readonly OrderService $orders,
    ) {}

    /**
     * @param  array{event?: string, event_id?: string, data?: array<string, mixed>}  $envelope
     */
    public function consume(array $envelope): void
    {
        $eventId = (string) ($envelope['event_id'] ?? '');
        $eventName = (string) ($envelope['event'] ?? '');
        $data = (array) ($envelope['data'] ?? []);

        if ($eventId === '' || $eventName === '') {
            throw new \InvalidArgumentException('Event envelope requires event and event_id.');
        }

        if (ProcessedEvent::query()->where('event_id', $eventId)->exists()) {
            Log::info('messaging.duplicate_skipped', ['event_id' => $eventId, 'event' => $eventName]);

            return;
        }

        DB::transaction(function () use ($eventId, $eventName, $data): void {
            $orderId = (string) ($data['order_id'] ?? '');
            if ($orderId === '') {
                throw new \InvalidArgumentException("Event [{$eventName}] missing order_id.");
            }

            match ($eventName) {
                'PaymentCreated' => $this->orders->updateStatus($orderId, Order::STATUS_PAYMENT_PENDING, 'Payment created.'),
                'PaymentSucceeded' => $this->orders->updateStatus($orderId, Order::STATUS_PAID, 'Payment succeeded.'),
                'PaymentFailed' => $this->orders->updateStatus($orderId, Order::STATUS_CANCELLED, 'Payment failed.'),
                'RefundCreated' => $this->orders->updateStatus($orderId, Order::STATUS_REFUNDED, 'Refund created.'),
                'ShipmentCreated' => $this->orders->updateStatus($orderId, Order::STATUS_PROCESSING, 'Shipment created.'),
                'OrderShipped' => $this->orders->updateStatus($orderId, Order::STATUS_SHIPPED, 'Order shipped.'),
                'OrderDelivered' => $this->orders->updateStatus($orderId, Order::STATUS_DELIVERED, 'Order delivered.'),
                default => Log::info('messaging.ignored_event', ['event' => $eventName]),
            };

            ProcessedEvent::query()->create([
                'event_id' => $eventId,
                'event_name' => $eventName,
                'processed_at' => now(),
            ]);
        });
    }
}
