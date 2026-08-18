<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class GatewayAuthMiddlewareTest extends TestCase
{
    public function test_public_auth_route_does_not_require_token(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertNotEquals(401, $response->status());
    }

    public function test_protected_route_requires_bearer_token(): void
    {
        $response = $this->getJson('/api/v1/users/me');

        $response->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_protected_route_accepts_bearer_token(): void
    {
        $response = $this->withToken('test-token')->getJson('/api/v1/users/me');

        $this->assertNotEquals(401, $response->status());
    }
}
