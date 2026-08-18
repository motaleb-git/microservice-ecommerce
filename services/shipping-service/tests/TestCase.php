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
     * @return array{user_id: string, order_id: string}
     */
    protected function fakeExternalServices(
        ?string $userId = null,
        ?string $orderId = null,
        string $orderStatus = 'PAID',
        string $country = 'US',
    ): array {
        $userId ??= (string) Str::uuid();
        $orderId ??= (string) Str::uuid();

        Http::fake(function (Request $request) use ($userId, $orderId, $orderStatus, $country) {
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

            if ($request->method() === 'GET' && preg_match('#/internal/v1/orders/[^/]+$#', $url) === 1) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'id' => $orderId,
                        'order_number' => 'ORD-TEST-001',
                        'user_id' => $userId,
                        'status' => $orderStatus,
                        'total' => 1521.98,
                        'currency' => 'USD',
                        'shipping_address' => [
                            'line1' => '123 Main St',
                            'city' => 'Metropolis',
                            'state' => 'NY',
                            'postal_code' => '10001',
                            'country' => $country,
                        ],
                    ],
                ], 200);
            }

            if ($request->method() === 'PATCH' && str_contains($url, '/status')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'id' => $orderId,
                        'status' => $request->data()['status'] ?? 'PROCESSING',
                    ],
                ], 200);
            }

            return Http::response(['success' => false, 'message' => 'Unexpected request: '.$url], 404);
        });

        return [
            'user_id' => $userId,
            'order_id' => $orderId,
        ];
    }

    protected function actingAsCustomer(string $userId): self
    {
        return $this->withToken('customer-access-token');
    }
}
