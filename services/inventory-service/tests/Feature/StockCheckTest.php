<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\InventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class StockCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InventorySeeder::class);
    }

    public function test_internal_can_check_stock_availability(): void
    {
        $this->getJson('/internal/v1/stock/check?sku=ACME-PHONE-X&quantity=5')
            ->assertOk()
            ->assertJsonPath('data.is_available', true)
            ->assertJsonPath('data.available_quantity', 100);

        $this->getJson('/internal/v1/stock/check?sku=ACME-PHONE-X&quantity=500')
            ->assertOk()
            ->assertJsonPath('data.is_available', false);
    }
}
