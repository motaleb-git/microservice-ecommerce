<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CartMergeTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_merge_guest_cart(): void
    {
        $userId = (string) Str::uuid();
        $setup = $this->fakeExternalServices(userId: $userId);
        $productId = $setup['product_id'];

        $guestResponse = $this->postJson('/api/v1/cart/items', [
            'product_id' => $productId,
            'quantity' => 1,
        ])->assertCreated();

        $guestToken = (string) $guestResponse->headers->get('X-Guest-Cart-Token');

        $this->actingAsCustomer($userId)
            ->postJson('/api/v1/cart/merge', [
                'guest_token' => $guestToken,
            ])
            ->assertOk()
            ->assertJsonPath('data.totals.item_count', 1)
            ->assertJsonPath('data.is_authenticated', true);
    }
}
