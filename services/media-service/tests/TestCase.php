<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsAdmin(?string $userId = null): self
    {
        $userId ??= (string) Str::uuid();

        Http::fake([
            config('auth-service.validate_url') => Http::response([
                'success' => true,
                'data' => [
                    'user_id' => $userId,
                    'email' => 'admin@example.com',
                    'name' => 'Admin User',
                    'roles' => ['admin'],
                    'permissions' => [],
                ],
            ], 200),
        ]);

        return $this->withToken('admin-access-token');
    }

    protected function actingAsCustomer(?string $userId = null): self
    {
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
        ]);

        return $this->withToken('customer-access-token');
    }
}
