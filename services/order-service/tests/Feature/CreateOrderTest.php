<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use App\Events\OrderCreated;
use Tests\TestCase;

final class CreateOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_order(): void
    {
        Event::fake([OrderCreated::class]);

        $setup = $this->fakeExternalServices();
        $userId = $setup['user_id'];
        $cartId = $setup['cart_id'];

        $response = $this->actingAsCustomer($userId)
            ->withHeader('Idempotency-Key', 'create-order-1')
            ->postJson('/api/v1/orders', [
                'cart_id' => $cartId,
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', Order::STATUS_PAYMENT_PENDING)
            ->assertJsonPath('data.cart_id', $cartId)
            ->assertJsonPath('data.user_id', $userId)
            ->assertJsonCount(1, 'data.items');

        $this->assertDatabaseHas('orders', [
            'cart_id' => $cartId,
            'user_id' => $userId,
            'status' => Order::STATUS_PAYMENT_PENDING,
            'idempotency_key' => 'create-order-1',
        ]);

        $this->assertDatabaseHas('invoices', [
            'order_id' => $response->json('data.id'),
        ]);

        Event::assertDispatched(OrderCreated::class);
    }

    public function test_order_creation_requires_idempotency_key(): void
    {
        $setup = $this->fakeExternalServices();

        $this->actingAsCustomer($setup['user_id'])
            ->postJson('/api/v1/orders', [
                'cart_id' => $setup['cart_id'],
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Idempotency-Key header is required.');
    }

    public function test_order_creation_is_idempotent(): void
    {
        $setup = $this->fakeExternalServices();
        $userId = $setup['user_id'];
        $cartId = $setup['cart_id'];

        $first = $this->actingAsCustomer($userId)
            ->withHeader('Idempotency-Key', 'create-order-idempotent')
            ->postJson('/api/v1/orders', [
                'cart_id' => $cartId,
            ])
            ->assertCreated();

        $second = $this->actingAsCustomer($userId)
            ->withHeader('Idempotency-Key', 'create-order-idempotent')
            ->postJson('/api/v1/orders', [
                'cart_id' => $cartId,
            ])
            ->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Order::query()->count());
    }
}
