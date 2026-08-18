<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class GatewayRoutingTest extends TestCase
{
    public function test_unknown_route_returns_not_found_envelope(): void
    {
        $response = $this->getJson('/api/v1/unknown/resource');

        $response->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => 'Route not found.',
            ]);
    }

    public function test_unavailable_service_returns_service_unavailable_envelope(): void
    {
        $response = $this->withToken('test-token')->getJson('/api/v1/users/me');

        $response->assertStatus(503)
            ->assertJson([
                'success' => false,
                'message' => 'Service temporarily unavailable.',
            ]);
    }

    public function test_correlation_headers_are_propagated(): void
    {
        $response = $this->withHeaders([
            'X-Correlation-ID' => 'test-correlation-id',
            'X-Request-ID' => 'test-request-id',
        ])->getJson('/api/v1');

        $response->assertOk()
            ->assertHeader('X-Correlation-ID', 'test-correlation-id')
            ->assertHeader('X-Request-ID', 'test-request-id');
    }
}
