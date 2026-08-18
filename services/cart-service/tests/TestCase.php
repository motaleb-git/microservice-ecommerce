<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /**
     * @return array{product_id: string, user_id: string}
     */
    protected function fakeExternalServices(
        ?string $productId = null,
        ?string $userId = null,
        float $price = 699.99,
        string $sku = 'ACME-PHONE-X',
    ): array {
        $productId ??= (string) Str::uuid();
        $userId ??= (string) Str::uuid();

        Http::fake([
            config('auth-service.validate_url') => Http::response([
                'success' => true,
                'data' => [
                    'user_id' => $userId,
                    'email' => 'customer@example.com',
                    'name' => 'Customer User',
                    'roles' => ['customer'],
                    'permissions' => [],
                ],
            ], 200),
            config('cart.catalog.product_url').'/*/price*' => Http::response([
                'success' => true,
                'data' => [
                    'product_id' => $productId,
                    'sku' => $sku,
                    'price' => $price,
                    'compare_at_price' => 799.99,
                    'currency' => 'USD',
                ],
            ], 200),
            config('cart.catalog.product_url').'/*' => Http::response([
                'success' => true,
                'data' => [
                    'id' => $productId,
                    'name' => 'Acme Phone X',
                    'sku' => $sku,
                    'price' => $price,
                ],
            ], 200),
            config('cart.inventory.check_url').'*' => Http::response([
                'success' => true,
                'data' => [
                    'sku' => $sku,
                    'requested_quantity' => 1,
                    'available_quantity' => 100,
                    'is_available' => true,
                ],
            ], 200),
            config('cart.coupon.validate_url') => Http::response([
                'success' => true,
                'data' => [
                    'valid' => true,
                    'discount_amount' => 50.00,
                    'code' => 'SAVE50',
                ],
            ], 200),
        ]);

        return [
            'product_id' => $productId,
            'user_id' => $userId,
        ];
    }

    protected function actingAsCustomer(string $userId): self
    {
        return $this->withToken('customer-access-token');
    }
}
