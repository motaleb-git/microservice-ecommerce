<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class GatewayMetricsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_metrics_endpoint_exposes_prometheus_text(): void
    {
        $this->get('/api/v1')->assertOk();
        $this->getJson('/api/v1/unknown/resource')->assertNotFound();

        $body = (string) $this->get('/metrics')
            ->assertOk()
            ->assertSee('ecommerce_up 1', false)
            ->getContent();
        $this->assertStringContainsString('ecommerce_up 1', $body);
        $this->assertStringContainsString('ecommerce_http_requests_total', $body);
        $this->assertStringContainsString('path="root"', $body);
        $this->assertStringContainsString('status="4xx"', $body);
        $this->assertStringContainsString('ecommerce_http_request_duration_seconds', $body);
    }

    public function test_metrics_path_is_not_recorded_as_a_request(): void
    {
        $this->get('/metrics')->assertOk();

        $body = (string) $this->get('/metrics')->getContent();
        $this->assertStringNotContainsString('path="metrics"', $body);
    }
}
