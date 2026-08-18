<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\OrderCancelled;
use App\Events\OrderCreated;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\ReturnRequest;
use App\Services\Clients\CartClient;
use App\Services\Clients\CatalogClient;
use App\Services\Clients\InventoryClient;
use App\Services\Clients\UserClient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class OrderService
{
    public function __construct(
        private readonly CartClient $cartClient,
        private readonly CatalogClient $catalogClient,
        private readonly InventoryClient $inventoryClient,
        private readonly UserClient $userClient,
    ) {}

    /**
     * @param  array{cart_id: string, shipping_address?: array<string, mixed>|null}  $payload
     */
    public function create(string $userId, array $payload, ?string $idempotencyKey = null): Order
    {
        if ($idempotencyKey !== null) {
            $existing = Order::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                return $existing->load(['items', 'statusHistory', 'invoice']);
            }
        }

        return DB::transaction(function () use ($userId, $payload, $idempotencyKey): Order {
            $cart = $this->cartClient->fetchCart($payload['cart_id']);
            $cartMeta = (array) ($cart['cart'] ?? []);
            $cartItems = (array) ($cart['items'] ?? []);
            $totals = (array) ($cart['totals'] ?? []);

            if (($cartMeta['status'] ?? null) !== 'active') {
                throw new UnprocessableEntityHttpException('Cart is not available for ordering.');
            }

            if ($cartItems === []) {
                throw new UnprocessableEntityHttpException('Cart is empty.');
            }

            if ((string) ($cartMeta['auth_user_id'] ?? '') !== $userId) {
                throw new UnprocessableEntityHttpException('Cart does not belong to the authenticated user.');
            }

            $shippingAddress = $payload['shipping_address']
                ?? $this->userClient->defaultShippingAddress($userId);

            $verifiedItems = [];
            $reserveItems = [];

            foreach ($cartItems as $item) {
                $pricing = $this->catalogClient->fetchPrice(
                    (string) $item['product_id'],
                    $item['variant_id'] ?? null,
                );

                if ($pricing['sku'] !== $item['sku']) {
                    throw new UnprocessableEntityHttpException('Cart item SKU mismatch detected.');
                }

                $unitPrice = $pricing['price'];
                $quantity = (int) $item['quantity'];

                $verifiedItems[] = [
                    'product_id' => (string) $item['product_id'],
                    'variant_id' => $item['variant_id'] ?? null,
                    'sku' => $pricing['sku'],
                    'name' => (string) $item['product_name'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => round($unitPrice * $quantity, 2),
                ];

                $reserveItems[] = [
                    'sku' => $pricing['sku'],
                    'quantity' => $quantity,
                ];
            }

            $orderId = (string) str()->uuid();
            $reservationId = $this->inventoryClient->reserve($orderId, $reserveItems);

            $subtotal = round((float) collect($verifiedItems)->sum('line_total'), 2);
            $discount = round((float) ($totals['discount'] ?? 0), 2);
            $tax = round((float) ($totals['tax'] ?? 0), 2);
            $shippingCost = round((float) ($totals['shipping_estimate'] ?? 0), 2);
            $total = round(max(0, $subtotal - $discount + $tax + $shippingCost), 2);

            $order = Order::query()->create([
                'id' => $orderId,
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $userId,
                'cart_id' => (string) $payload['cart_id'],
                'stock_reservation_id' => $reservationId,
                'status' => Order::STATUS_PAYMENT_PENDING,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'shipping_cost' => $shippingCost,
                'total' => $total,
                'currency' => (string) ($totals['currency'] ?? 'USD'),
                'coupon_code' => $cartMeta['coupon_code'] ?? null,
                'shipping_address' => $shippingAddress,
                'billing_address' => $payload['billing_address'] ?? $shippingAddress,
                'idempotency_key' => $idempotencyKey,
            ]);

            foreach ($verifiedItems as $item) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    ...$item,
                ]);
            }

            $this->recordStatus($order, Order::STATUS_PENDING, 'Order created.');
            $this->recordStatus($order, Order::STATUS_PAYMENT_PENDING, 'Awaiting payment.');

            Invoice::query()->create([
                'order_id' => $order->id,
                'invoice_number' => 'INV-'.$order->order_number,
                'amount' => $order->total,
                'issued_at' => now(),
            ]);

            $this->cartClient->checkout((string) $payload['cart_id']);

            $order = $order->load(['items', 'statusHistory', 'invoice']);

            OrderCreated::dispatch($order);

            return $order;
        });
    }

    public function paginateForUser(string $userId, int $perPage = 20): LengthAwarePaginator
    {
        return Order::query()
            ->with('items')
            ->where('user_id', $userId)
            ->latest()
            ->paginate(min(max($perPage, 1), 100));
    }

    public function findForUser(string $userId, string $orderId): Order
    {
        return Order::query()
            ->with(['items', 'statusHistory', 'invoice'])
            ->where('user_id', $userId)
            ->findOrFail($orderId);
    }

    public function find(string $orderId): Order
    {
        return Order::query()
            ->with(['items', 'statusHistory', 'invoice'])
            ->findOrFail($orderId);
    }

    public function cancel(string $userId, string $orderId, string $reason = 'user_request'): Order
    {
        return DB::transaction(function () use ($userId, $orderId, $reason): Order {
            $order = Order::query()->lockForUpdate()->where('user_id', $userId)->findOrFail($orderId);

            if (! in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_PAYMENT_PENDING], true)) {
                throw new ConflictHttpException('Order cannot be cancelled in its current status.');
            }

            $this->inventoryClient->release($order->id, $reason === 'user_request' ? 'order_cancelled' : $reason);

            $order->update([
                'status' => Order::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ]);

            $this->recordStatus($order, Order::STATUS_CANCELLED, 'Order cancelled.');

            OrderCancelled::dispatch($order, $reason, 'customer');

            return $order->fresh(['items', 'statusHistory', 'invoice']);
        });
    }

    public function requestReturn(string $userId, string $orderId, string $reason): ReturnRequest
    {
        $order = $this->findForUser($userId, $orderId);

        if ($order->status !== Order::STATUS_DELIVERED) {
            throw new UnprocessableEntityHttpException('Only delivered orders can be returned.');
        }

        $returnRequest = ReturnRequest::query()->create([
            'order_id' => $order->id,
            'user_id' => $userId,
            'status' => ReturnRequest::STATUS_REQUESTED,
            'reason' => $reason,
        ]);

        $this->updateStatus($order->id, Order::STATUS_RETURN_REQUESTED, 'Return requested by customer.');

        return $returnRequest;
    }

    public function updateStatus(string $orderId, string $status, ?string $note = null): Order
    {
        return DB::transaction(function () use ($orderId, $status, $note): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $order->update(['status' => $status]);
            $this->recordStatus($order, $status, $note);

            return $order->fresh(['items', 'statusHistory', 'invoice']);
        });
    }

    private function recordStatus(Order $order, string $status, ?string $note = null): void
    {
        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'status' => $status,
            'note' => $note,
            'created_at' => now(),
        ]);
    }

    private function generateOrderNumber(): string
    {
        return 'ORD-'.now()->format('Ymd').'-'.strtoupper(substr((string) str()->uuid(), 0, 8));
    }
}
