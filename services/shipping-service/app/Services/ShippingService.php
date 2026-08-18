<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\OrderDelivered;
use App\Events\OrderShipped;
use App\Events\ShipmentCreated;
use App\Models\Shipment;
use App\Models\ShippingMethod;
use App\Models\TrackingEvent;
use App\Services\Clients\OrderClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ShippingService
{
    public function __construct(
        private readonly OrderClient $orderClient,
        private readonly RateCalculator $rateCalculator,
    ) {}

    /**
     * @return list<\App\Models\ShippingMethod>
     */
    public function listMethods(): array
    {
        return ShippingMethod::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->all();
    }

    /**
     * @param  array{country: string, order_amount?: float|null, weight_kg?: float|null, method_code?: string|null}  $input
     * @return list<array<string, mixed>>
     */
    public function calculateRates(array $input): array
    {
        return $this->rateCalculator->calculate($input);
    }

    /**
     * @param  array{order_id: string, method_code?: string|null, weight_kg?: float|null}  $payload
     */
    public function createShipment(array $payload, ?string $idempotencyKey = null): Shipment
    {
        if ($idempotencyKey !== null) {
            $existing = Shipment::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                return $existing->load(['method', 'trackingEvents']);
            }
        }

        return DB::transaction(function () use ($payload, $idempotencyKey): Shipment {
            $order = $this->orderClient->fetchOrder($payload['order_id']);

            $orderStatus = (string) ($order['status'] ?? '');
            if (! in_array($orderStatus, ['PAID', 'PROCESSING'], true)) {
                throw new UnprocessableEntityHttpException('Order is not ready for shipment.');
            }

            $existing = Shipment::query()->where('order_id', $payload['order_id'])->first();
            if ($existing !== null) {
                throw new ConflictHttpException('Shipment already exists for this order.');
            }

            $address = (array) ($order['shipping_address'] ?? []);
            $country = strtoupper((string) ($address['country'] ?? ''));
            if ($country === '') {
                throw new UnprocessableEntityHttpException('Order shipping address is missing a country.');
            }

            $quotes = $this->rateCalculator->calculate([
                'country' => $country,
                'order_amount' => (float) ($order['total'] ?? 0),
                'weight_kg' => (float) ($payload['weight_kg'] ?? 1),
                'method_code' => $payload['method_code'] ?? null,
            ]);

            $quote = $quotes[0];
            $method = ShippingMethod::query()->findOrFail($quote['method_id']);

            $shipment = Shipment::query()->create([
                'id' => (string) Str::uuid(),
                'order_id' => (string) $payload['order_id'],
                'user_id' => (string) ($order['user_id'] ?? ''),
                'shipping_method_id' => $method->id,
                'status' => Shipment::STATUS_PENDING,
                'carrier' => $method->carrier,
                'shipping_cost' => $quote['amount'],
                'currency' => $quote['currency'],
                'shipping_address' => $address,
                'estimated_delivery' => now()->addDays($method->estimated_days_max),
                'idempotency_key' => $idempotencyKey,
            ]);

            $this->recordTracking(
                $shipment,
                Shipment::STATUS_PENDING,
                'Shipment created and awaiting fulfillment.',
            );

            $shipment = $shipment->load(['method', 'trackingEvents']);

            ShipmentCreated::dispatch($shipment);

            try {
                $this->orderClient->updateStatus($shipment->order_id, 'PROCESSING', 'Shipment created.');
            } catch (\Throwable) {
                // Best-effort until RabbitMQ consumers land in Phase 18.
            }

            return $shipment;
        });
    }

    public function find(string $shipmentId): Shipment
    {
        return Shipment::query()
            ->with(['method', 'trackingEvents'])
            ->findOrFail($shipmentId);
    }

    public function findForUser(string $userId, string $shipmentId): Shipment
    {
        return Shipment::query()
            ->with(['method', 'trackingEvents'])
            ->where('user_id', $userId)
            ->findOrFail($shipmentId);
    }

    public function updateStatus(
        string $shipmentId,
        string $status,
        ?string $description = null,
        ?string $location = null,
        ?string $trackingNumber = null,
    ): Shipment {
        return DB::transaction(function () use ($shipmentId, $status, $description, $location, $trackingNumber): Shipment {
            $shipment = Shipment::query()->lockForUpdate()->findOrFail($shipmentId);
            $orderNumber = null;

            try {
                $order = $this->orderClient->fetchOrder($shipment->order_id);
                $orderNumber = isset($order['order_number']) ? (string) $order['order_number'] : null;
            } catch (\Throwable) {
                // Order metadata is optional for event payloads.
            }

            if ($shipment->status === Shipment::STATUS_DELIVERED || $shipment->status === Shipment::STATUS_FAILED) {
                throw new ConflictHttpException('Shipment is already in a terminal status.');
            }

            $updates = ['status' => $status];

            if ($status === Shipment::STATUS_SHIPPED) {
                $updates['tracking_number'] = $trackingNumber
                    ?: ($shipment->tracking_number ?: $this->generateTrackingNumber($shipment->carrier));
                $updates['shipped_at'] = $shipment->shipped_at ?? now();
            }

            if ($status === Shipment::STATUS_DELIVERED) {
                $updates['delivered_at'] = now();
                if ($shipment->tracking_number === null) {
                    $updates['tracking_number'] = $this->generateTrackingNumber($shipment->carrier);
                }
            }

            $shipment->update($updates);

            $this->recordTracking(
                $shipment,
                $status,
                $description ?? $this->defaultStatusDescription($status),
                $location,
            );

            $shipment = $shipment->fresh(['method', 'trackingEvents']);

            if ($status === Shipment::STATUS_SHIPPED) {
                OrderShipped::dispatch($shipment, $orderNumber);
                try {
                    $this->orderClient->updateStatus($shipment->order_id, 'SHIPPED', 'Shipment dispatched.');
                } catch (\Throwable) {
                }
            }

            if ($status === Shipment::STATUS_DELIVERED) {
                OrderDelivered::dispatch($shipment, $orderNumber);
                try {
                    $this->orderClient->updateStatus($shipment->order_id, 'DELIVERED', 'Shipment delivered.');
                } catch (\Throwable) {
                }
            }

            return $shipment;
        });
    }

    private function recordTracking(
        Shipment $shipment,
        string $status,
        ?string $description = null,
        ?string $location = null,
    ): void {
        TrackingEvent::query()->create([
            'shipment_id' => $shipment->id,
            'status' => $status,
            'description' => $description,
            'location' => $location,
            'occurred_at' => now(),
        ]);
    }

    private function generateTrackingNumber(string $carrier): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $carrier) ?: 'SHIP', 0, 3));

        return $prefix.now()->format('ymd').strtoupper(Str::random(8));
    }

    private function defaultStatusDescription(string $status): string
    {
        return match ($status) {
            Shipment::STATUS_PROCESSING => 'Shipment is being prepared.',
            Shipment::STATUS_SHIPPED => 'Package handed to carrier.',
            Shipment::STATUS_IN_TRANSIT => 'Package is in transit.',
            Shipment::STATUS_OUT_FOR_DELIVERY => 'Package is out for delivery.',
            Shipment::STATUS_DELIVERED => 'Package delivered successfully.',
            Shipment::STATUS_FAILED => 'Delivery attempt failed.',
            default => 'Shipment status updated.',
        };
    }
}
