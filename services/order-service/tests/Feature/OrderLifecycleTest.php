<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\OrderCancelled;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

final class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_list_and_view_orders(): void
    {
        $userId = (string) Str::uuid();
        $otherUserId = (string) Str::uuid();
        $order = $this->createOrderForUser($userId);
        $this->createOrderForUser($otherUserId);

        $this->fakeExternalServices(userId: $userId);

        $this->actingAsCustomer($userId)
            ->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $order->id);

        $this->actingAsCustomer($userId)
            ->getJson('/api/v1/orders/'.$order->id)
            ->assertOk()
            ->assertJsonPath('data.order_number', $order->order_number);

        $this->actingAsCustomer($userId)
            ->getJson('/api/v1/orders/'.$order->id.'/timeline')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAsCustomer($userId)
            ->getJson('/api/v1/orders/'.$order->id.'/invoice')
            ->assertOk()
            ->assertJsonPath('data.invoice_number', 'INV-'.$order->order_number);

        $this->actingAsCustomer($userId)
            ->getJson('/api/v1/orders/'.$order->id.'/tracking')
            ->assertOk()
            ->assertJsonPath('data.status', Order::STATUS_PAYMENT_PENDING);
    }

    public function test_user_can_cancel_payment_pending_order(): void
    {
        Event::fake([OrderCancelled::class]);

        $userId = (string) Str::uuid();
        $order = $this->createOrderForUser($userId);
        $this->fakeExternalServices(userId: $userId);

        $this->actingAsCustomer($userId)
            ->postJson('/api/v1/orders/'.$order->id.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', Order::STATUS_CANCELLED);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_CANCELLED,
        ]);

        Event::assertDispatched(OrderCancelled::class);
    }

    public function test_user_can_request_return_for_delivered_order(): void
    {
        $userId = (string) Str::uuid();
        $order = $this->createOrderForUser($userId, Order::STATUS_DELIVERED);
        $this->fakeExternalServices(userId: $userId);

        $this->actingAsCustomer($userId)
            ->postJson('/api/v1/orders/'.$order->id.'/return', [
                'reason' => 'Item damaged on arrival.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'requested');

        $this->assertDatabaseHas('return_requests', [
            'order_id' => $order->id,
            'user_id' => $userId,
            'reason' => 'Item damaged on arrival.',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_RETURN_REQUESTED,
        ]);
    }

    public function test_internal_api_can_fetch_and_update_order_status(): void
    {
        $userId = (string) Str::uuid();
        $order = $this->createOrderForUser($userId);

        $this->getJson('/internal/v1/orders/'.$order->id)
            ->assertOk()
            ->assertJsonPath('data.id', $order->id);

        $this->patchJson('/internal/v1/orders/'.$order->id.'/status', [
            'status' => Order::STATUS_PAID,
            'note' => 'Payment confirmed.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', Order::STATUS_PAID);

        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id,
            'status' => Order::STATUS_PAID,
            'note' => 'Payment confirmed.',
        ]);
    }

    private function createOrderForUser(string $userId, string $status = Order::STATUS_PAYMENT_PENDING): Order
    {
        $order = Order::query()->create([
            'id' => (string) Str::uuid(),
            'order_number' => 'ORD-TEST-'.strtoupper(substr((string) Str::uuid(), 0, 8)),
            'user_id' => $userId,
            'cart_id' => (string) Str::uuid(),
            'stock_reservation_id' => (string) Str::uuid(),
            'status' => $status,
            'subtotal' => 1399.98,
            'discount' => 0,
            'tax' => 112.0,
            'shipping_cost' => 10.0,
            'total' => 1521.98,
            'currency' => 'USD',
            'shipping_address' => [
                'line1' => '123 Main St',
                'city' => 'Metropolis',
                'country' => 'US',
            ],
            'billing_address' => [
                'line1' => '123 Main St',
                'city' => 'Metropolis',
                'country' => 'US',
            ],
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => (string) Str::uuid(),
            'sku' => 'ACME-PHONE-X',
            'name' => 'Acme Phone X',
            'quantity' => 2,
            'unit_price' => 699.99,
            'line_total' => 1399.98,
        ]);

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'status' => Order::STATUS_PENDING,
            'note' => 'Order created.',
            'created_at' => now(),
        ]);

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'status' => $status,
            'note' => 'Awaiting payment.',
            'created_at' => now()->addSecond(),
        ]);

        Invoice::query()->create([
            'order_id' => $order->id,
            'invoice_number' => 'INV-'.$order->order_number,
            'amount' => $order->total,
            'issued_at' => now(),
        ]);

        return $order;
    }
}
