<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsAuthUser(?string $userId = null, ?string $email = null): self
    {
        $userId ??= (string) Str::uuid();
        $email ??= 'user@example.com';

        Http::fake([
            config('auth-service.validate_url') => Http::response([
                'success' => true,
                'data' => [
                    'user_id' => $userId,
                    'email' => $email,
                    'name' => 'Test User',
                    'roles' => ['customer'],
                    'permissions' => [],
                ],
            ], 200),
        ]);

        return $this->withToken('test-access-token');
    }
}
