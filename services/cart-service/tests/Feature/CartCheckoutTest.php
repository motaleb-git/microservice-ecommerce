<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_checkout_marks_cart_as_checked_out(): void
    {
        $userId = (string) Str::uuid();
        $setup = $this->fakeExternalServices(userId: $userId);
        $productId = $setup['product_id'];

        $this->actingAsCustomer($userId)
            ->postJson('/api/v1/cart/items', [
                'product_id' => $productId,
                'quantity' => 1,
            ])
            ->assertCreated();

        $cartId = (string) Cart::query()->where('auth_user_id', $userId)->value('id');

        $this->postJson('/internal/v1/carts/'.$cartId.'/checkout')
            ->assertOk()
            ->assertJsonPath('data.cart.status', Cart::STATUS_CHECKED_OUT);

        $this->assertDatabaseHas('carts', [
            'id' => $cartId,
            'status' => Cart::STATUS_CHECKED_OUT,
        ]);
    }
}
