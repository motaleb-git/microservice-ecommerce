<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\StockLevel;
use App\Models\Warehouse;
use Database\Seeders\InventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class StockLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InventorySeeder::class);
    }

    public function test_stock_can_be_reserved_deducted_and_released(): void
    {
        $orderId = (string) Str::uuid();

        $reserveResponse = $this->postJson('/internal/v1/stock/reserve', [
            'order_id' => $orderId,
            'items' => [
                ['sku' => 'ACME-PHONE-X', 'quantity' => 2],
            ],
        ]);

        $reserveResponse->assertCreated()
            ->assertJsonPath('data.status', 'active');

        $mainWarehouse = Warehouse::query()->where('code', 'MAIN')->firstOrFail();
        $stock = StockLevel::query()
            ->where('warehouse_id', $mainWarehouse->id)
            ->where('sku', 'ACME-PHONE-X')
            ->firstOrFail();

        $this->assertSame(100, $stock->quantity);
        $this->assertSame(2, $stock->reserved_quantity);

        $this->postJson('/internal/v1/stock/deduct', [
            'order_id' => $orderId,
        ])->assertOk();

        $stock->refresh();
        $this->assertSame(98, $stock->quantity);
        $this->assertSame(0, $stock->reserved_quantity);

        $secondOrderId = (string) Str::uuid();

        $this->postJson('/internal/v1/stock/reserve', [
            'order_id' => $secondOrderId,
            'items' => [
                ['sku' => 'ACME-PHONE-X', 'quantity' => 3],
            ],
        ])->assertCreated();

        $this->postJson('/internal/v1/stock/release', [
            'order_id' => $secondOrderId,
            'reason' => 'payment_failed',
        ])->assertOk();

        $stock->refresh();
        $this->assertSame(98, $stock->quantity);
        $this->assertSame(0, $stock->reserved_quantity);
    }

    public function test_reserve_is_idempotent_for_same_order(): void
    {
        $orderId = (string) Str::uuid();

        $first = $this->postJson('/internal/v1/stock/reserve', [
            'order_id' => $orderId,
            'items' => [
                ['sku' => 'ACME-PHONE-X', 'quantity' => 1],
            ],
        ])->assertCreated();

        $second = $this->postJson('/internal/v1/stock/reserve', [
            'order_id' => $orderId,
            'items' => [
                ['sku' => 'ACME-PHONE-X', 'quantity' => 1],
            ],
        ])->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));

        $mainWarehouse = Warehouse::query()->where('code', 'MAIN')->firstOrFail();
        $stock = StockLevel::query()
            ->where('warehouse_id', $mainWarehouse->id)
            ->where('sku', 'ACME-PHONE-X')
            ->firstOrFail();

        $this->assertSame(1, $stock->reserved_quantity);
    }
}
