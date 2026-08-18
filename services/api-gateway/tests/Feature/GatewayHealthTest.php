<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class GatewayHealthTest extends TestCase
{
    public function test_health_endpoint_returns_gateway_status(): void
    {
        $response = $this->get('/health');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'service' => 'api-gateway',
                ],
            ])
            ->assertHeader('X-Request-ID')
            ->assertHeader('X-Correlation-ID');
    }
}
