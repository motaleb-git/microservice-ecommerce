<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GuestCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_add_item_and_view_cart(): void
    {
        $setup = $this->fakeExternalServices();
        $productId = $setup['product_id'];

        $addResponse = $this->postJson('/api/v1/cart/items', [
            'product_id' => $productId,
            'quantity' => 1,
        ]);

        $addResponse->assertCreated()
            ->assertJsonPath('data.totals.item_count', 1)
            ->assertJsonPath('data.totals.subtotal', 699.99);

        $guestToken = $addResponse->headers->get('X-Guest-Cart-Token');
        $this->assertNotEmpty($guestToken);

        $this->withHeader('X-Guest-Cart-Token', (string) $guestToken)
            ->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonCount(1, 'data.items');
    }
}
