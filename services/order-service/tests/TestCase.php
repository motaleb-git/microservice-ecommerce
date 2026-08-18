<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /**
     * @return array{
     *     user_id: string,
     *     cart_id: string,
     *     product_id: string,
     *     reservation_id: string,
     *     sku: string,
     *     price: float
     * }
     */
    protected function fakeExternalServices(
        ?string $userId = null,
        ?string $cartId = null,
        ?string $productId = null,
        float $price = 699.99,
        string $sku = 'ACME-PHONE-X',
    ): array {
        $userId ??= (string) Str::uuid();
        $cartId ??= (string) Str::uuid();
        $productId ??= (string) Str::uuid();
        $reservationId = (string) Str::uuid();

        Http::fake(function (Request $request) use ($userId, $cartId, $productId, $price, $sku, $reservationId) {
            $url = $request->url();

            if (str_contains($url, '/tokens/validate')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'user_id' => $userId,
                        'email' => 'customer@example.com',
                        'name' => 'Customer User',
                        'roles' => ['customer'],
                        'permissions' => [],
                    ],
                ], 200);
            }

            if ($request->method() === 'GET' && preg_match('#/internal/v1/carts/[^/]+$#', $url) === 1) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'cart' => [
                            'id' => $cartId,
                            'auth_user_id' => $userId,
                            'status' => 'active',
                            'currency' => 'USD',
                            'coupon_code' => null,
                        ],
                        'items' => [[
                            'id' => (string) Str::uuid(),
                            'product_id' => $productId,
                            'variant_id' => null,
                            'sku' => $sku,
                            'product_name' => 'Acme Phone X',
                            'quantity' => 2,
                            'unit_price' => $price,
                            'line_total' => round($price * 2, 2),
                        ]],
                        'totals' => [
                            'subtotal' => round($price * 2, 2),
                            'discount' => 0.0,
                            'tax' => 112.0,
                            'shipping_estimate' => 10.0,
                            'total' => round(($price * 2) + 112.0 + 10.0, 2),
                            'currency' => 'USD',
                        ],
                    ],
                ], 200);
            }

            if ($request->method() === 'POST' && str_contains($url, '/checkout')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'cart' => [
                            'id' => $cartId,
                            'status' => 'checked_out',
                        ],
                    ],
                ], 200);
            }

            if ($request->method() === 'GET' && str_contains($url, '/price')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'product_id' => $productId,
                        'sku' => $sku,
                        'price' => $price,
                        'currency' => 'USD',
                    ],
                ], 200);
            }

            if ($request->method() === 'POST' && str_contains($url, '/stock/reserve')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'id' => $reservationId,
                        'order_id' => $request->data()['order_id'] ?? null,
                        'status' => 'active',
                    ],
                ], 201);
            }

            if ($request->method() === 'POST' && str_contains($url, '/stock/release')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'released' => true,
                    ],
                ], 200);
            }

            if ($request->method() === 'GET' && str_contains($url, '/addresses/default')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'line1' => '123 Main St',
                        'city' => 'Metropolis',
                        'state' => 'NY',
                        'postal_code' => '10001',
                        'country' => 'US',
                    ],
                ], 200);
            }

            return Http::response(['success' => false, 'message' => 'Unexpected request: '.$url], 404);
        });

        return [
            'user_id' => $userId,
            'cart_id' => $cartId,
            'product_id' => $productId,
            'reservation_id' => $reservationId,
            'sku' => $sku,
            'price' => $price,
        ];
    }

    protected function actingAsCustomer(string $userId): self
    {
        return $this->withToken('customer-access-token');
    }
}
