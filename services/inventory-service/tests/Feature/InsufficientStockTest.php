<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\InventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class InsufficientStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InventorySeeder::class);
    }

    public function test_reserve_fails_when_stock_is_insufficient(): void
    {
        $this->postJson('/internal/v1/stock/reserve', [
            'order_id' => (string) Str::uuid(),
            'items' => [
                ['sku' => 'ACME-PHONE-X', 'quantity' => 500],
            ],
        ])->assertStatus(409);
    }
}
