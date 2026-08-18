<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\StockLevel;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $mainWarehouse = Warehouse::query()->create([
            'name' => 'Main Warehouse',
            'code' => 'MAIN',
            'city' => 'Dhaka',
            'country' => 'BD',
            'is_active' => true,
            'is_default' => true,
            'low_stock_threshold' => 10,
        ]);

        $secondaryWarehouse = Warehouse::query()->create([
            'name' => 'Regional Warehouse',
            'code' => 'REG2',
            'city' => 'Chittagong',
            'country' => 'BD',
            'is_active' => true,
            'is_default' => false,
            'low_stock_threshold' => 5,
        ]);

        StockLevel::query()->create([
            'warehouse_id' => $mainWarehouse->id,
            'sku' => 'ACME-PHONE-X',
            'quantity' => 100,
            'reserved_quantity' => 0,
        ]);

        StockLevel::query()->create([
            'warehouse_id' => $secondaryWarehouse->id,
            'sku' => 'ACME-PHONE-X',
            'quantity' => 25,
            'reserved_quantity' => 0,
        ]);
    }
}
