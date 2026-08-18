<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class GatewayInfoTest extends TestCase
{
    public function test_gateway_info_endpoint_returns_success_envelope(): void
    {
        $response = $this->getJson('/api/v1');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'API Gateway is running.',
                'data' => [
                    'service' => 'api-gateway',
                    'version' => 'v1',
                ],
            ]);
    }

    public function test_root_redirects_to_api_v1(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/api/v1');
    }
}
