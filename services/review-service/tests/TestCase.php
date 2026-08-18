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
     * @return array{user_id: string, product_id: string, order_id: string}
     */
    protected function fakeExternalServices(
        ?string $userId = null,
        ?string $productId = null,
        bool $verifiedPurchase = true,
        array $roles = ['customer'],
    ): array {
        $userId ??= (string) Str::uuid();
        $productId ??= (string) Str::uuid();
        $orderId = (string) Str::uuid();

        Http::fake(function (Request $request) use ($userId, $productId, $orderId, $verifiedPurchase, $roles) {
            $url = $request->url();

            if (str_contains($url, '/tokens/validate')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'user_id' => $userId,
                        'email' => 'user@example.com',
                        'name' => 'Test User',
                        'roles' => $roles,
                        'permissions' => [],
                    ],
                ], 200);
            }

            if ($request->method() === 'GET' && str_contains($url, '/products/')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'id' => $productId,
                        'name' => 'Acme Phone X',
                    ],
                ], 200);
            }

            if ($request->method() === 'GET' && str_contains($url, '/orders')) {
                if (! $verifiedPurchase) {
                    return Http::response(['success' => true, 'data' => []], 200);
                }

                return Http::response([
                    'success' => true,
                    'data' => [[
                        'id' => $orderId,
                        'status' => 'DELIVERED',
                        'items' => [[
                            'product_id' => $productId,
                            'sku' => 'ACME-PHONE-X',
                        ]],
                    ]],
                ], 200);
            }

            return Http::response(['success' => false, 'message' => 'Unexpected: '.$url], 404);
        });

        return [
            'user_id' => $userId,
            'product_id' => $productId,
            'order_id' => $orderId,
        ];
    }

    protected function actingAsCustomer(string $userId): self
    {
        return $this->withToken('customer-access-token');
    }

    protected function actingAsAdmin(string $userId): self
    {
        return $this->withToken('admin-access-token');
    }
}
