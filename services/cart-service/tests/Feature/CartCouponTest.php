<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CartCouponTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_apply_and_remove_coupon(): void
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

        $this->actingAsCustomer($userId)
            ->postJson('/api/v1/cart/coupon', [
                'code' => 'SAVE50',
            ])
            ->assertOk()
            ->assertJsonPath('data.cart.coupon_code', 'SAVE50')
            ->assertJsonPath('data.totals.discount', 50);

        $this->actingAsCustomer($userId)
            ->deleteJson('/api/v1/cart/coupon')
            ->assertOk()
            ->assertJsonPath('data.cart.coupon_code', null)
            ->assertJsonPath('data.totals.discount', 0);
    }
}
