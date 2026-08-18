<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\ShippingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ShippingRatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ShippingSeeder::class);
    }

    public function test_can_list_shipping_methods(): void
    {
        $this->getJson('/api/v1/shipping/methods')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data');
    }

    public function test_can_calculate_domestic_rates(): void
    {
        $response = $this->postJson('/api/v1/shipping/rates', [
            'country' => 'US',
            'order_amount' => 100,
            'weight_kg' => 2,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertGreaterThanOrEqual(3, count($response->json('data')));
        $this->assertSame('US_DOMESTIC', $response->json('data.0.zone_code'));
    }

    public function test_can_calculate_international_rates(): void
    {
        $this->postJson('/api/v1/shipping/rates', [
            'country' => 'BD',
            'order_amount' => 100,
            'weight_kg' => 1,
            'method_code' => 'standard',
        ])
            ->assertOk()
            ->assertJsonPath('data.0.method_code', 'standard')
            ->assertJsonPath('data.0.zone_code', 'INTERNATIONAL');
    }

    public function test_internal_rate_calculate_endpoint(): void
    {
        $this->getJson('/internal/v1/rates/calculate?country=US&order_amount=50&weight_kg=1')
            ->assertOk()
            ->assertJsonPath('success', true);
    }
}
