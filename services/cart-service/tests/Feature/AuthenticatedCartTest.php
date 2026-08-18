<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AuthenticatedCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_manage_cart_items(): void
    {
        $userId = (string) Str::uuid();
        $setup = $this->fakeExternalServices(userId: $userId);
        $productId = $setup['product_id'];

        $this->actingAsCustomer($userId)
            ->postJson('/api/v1/cart/items', [
                'product_id' => $productId,
                'quantity' => 2,
            ])
            ->assertCreated()
            ->assertJsonPath('data.totals.item_count', 2);

        $itemId = (string) $this->actingAsCustomer($userId)
            ->getJson('/api/v1/cart')
            ->json('data.items.0.id');

        $this->actingAsCustomer($userId)
            ->putJson('/api/v1/cart/items/'.$itemId, [
                'quantity' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('data.totals.item_count', 1);

        $this->actingAsCustomer($userId)
            ->deleteJson('/api/v1/cart/items/'.$itemId)
            ->assertOk()
            ->assertJsonCount(0, 'data.items');

        $this->assertDatabaseHas('carts', [
            'auth_user_id' => $userId,
            'status' => Cart::STATUS_ACTIVE,
        ]);
    }
}
