<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Warehouse;
use Database\Seeders\InventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class InventoryAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InventorySeeder::class);
    }

    public function test_admin_can_list_warehouses_and_adjust_stock(): void
    {
        $warehouse = Warehouse::query()->where('code', 'MAIN')->firstOrFail();

        $this->actingAsAdmin()
            ->getJson('/api/v1/inventory/warehouses')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAsAdmin()
            ->getJson('/api/v1/inventory/products/ACME-PHONE-X')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAsAdmin()
            ->postJson('/api/v1/inventory/adjustments', [
                'warehouse_id' => $warehouse->id,
                'sku' => 'ACME-BUDS-PRO',
                'quantity_change' => 50,
                'notes' => 'Initial stock receipt',
            ])
            ->assertOk()
            ->assertJsonPath('data.quantity', 50);
    }
}
