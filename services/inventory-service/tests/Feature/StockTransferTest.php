<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\StockLevel;
use App\Models\Warehouse;
use Database\Seeders\InventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class StockTransferTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InventorySeeder::class);
    }

    public function test_internal_can_transfer_stock_between_warehouses(): void
    {
        $mainWarehouse = Warehouse::query()->where('code', 'MAIN')->firstOrFail();
        $regionalWarehouse = Warehouse::query()->where('code', 'REG2')->firstOrFail();

        $this->postJson('/internal/v1/stock/transfer', [
            'from_warehouse_id' => $mainWarehouse->id,
            'to_warehouse_id' => $regionalWarehouse->id,
            'sku' => 'ACME-PHONE-X',
            'quantity' => 10,
        ])->assertCreated();

        $mainStock = StockLevel::query()
            ->where('warehouse_id', $mainWarehouse->id)
            ->where('sku', 'ACME-PHONE-X')
            ->firstOrFail();
        $regionalStock = StockLevel::query()
            ->where('warehouse_id', $regionalWarehouse->id)
            ->where('sku', 'ACME-PHONE-X')
            ->firstOrFail();

        $this->assertSame(90, $mainStock->quantity);
        $this->assertSame(35, $regionalStock->quantity);
    }
}
