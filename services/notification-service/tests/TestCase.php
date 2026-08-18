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
     * @return array{user_id: string, email: string}
     */
    protected function fakeExternalServices(
        ?string $userId = null,
        string $email = 'customer@example.com',
        bool $emailEnabled = true,
    ): array {
        $userId ??= (string) Str::uuid();

        Http::fake(function (Request $request) use ($userId, $email, $emailEnabled) {
            $url = $request->url();

            if (str_contains($url, '/tokens/validate')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'user_id' => $userId,
                        'email' => $email,
                        'name' => 'Customer User',
                        'roles' => ['customer'],
                        'permissions' => [],
                    ],
                ], 200);
            }

            if ($request->method() === 'GET' && str_contains($url, '/users/')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'id' => $userId,
                        'email' => $email,
                        'phone' => '+10000000000',
                        'preferences' => [
                            'email' => $emailEnabled,
                            'sms' => true,
                            'push' => true,
                            'in_app' => true,
                        ],
                    ],
                ], 200);
            }

            return Http::response(['success' => false, 'message' => 'Unexpected: '.$url], 404);
        });

        return [
            'user_id' => $userId,
            'email' => $email,
        ];
    }

    protected function actingAsCustomer(string $userId): self
    {
        return $this->withToken('customer-access-token');
    }
}
