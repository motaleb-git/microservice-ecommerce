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
     * @return array{user_id: string, order_id: string, amount: float}
     */
    protected function fakeExternalServices(
        ?string $userId = null,
        ?string $orderId = null,
        float $amount = 1521.98,
        string $orderStatus = 'PAYMENT_PENDING',
    ): array {
        $userId ??= (string) Str::uuid();
        $orderId ??= (string) Str::uuid();

        Http::fake(function (Request $request) use ($userId, $orderId, $amount, $orderStatus) {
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
                        'user_id' => $userId,
                        'status' => $orderStatus,
                        'total' => $amount,
                        'currency' => 'USD',
                    ],
                ], 200);
            }

            if ($request->method() === 'PATCH' && str_contains($url, '/status')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'id' => $orderId,
                        'status' => $request->data()['status'] ?? 'PAID',
                    ],
                ], 200);
            }

            return Http::response(['success' => false, 'message' => 'Unexpected request: '.$url], 404);
        });

        return [
            'user_id' => $userId,
            'order_id' => $orderId,
            'amount' => $amount,
        ];
    }

    protected function actingAsCustomer(string $userId): self
    {
        return $this->withToken('customer-access-token');
    }
}
