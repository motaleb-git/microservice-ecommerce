<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class InternalProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_internal_can_fetch_product_price(): void
    {
        $productId = (string) Product::query()->where('sku', 'ACME-PHONE-X')->value('id');

        $this->getJson('/internal/v1/products/'.$productId.'/price')
            ->assertOk()
            ->assertJsonPath('data.price', 699.99)
            ->assertJsonPath('data.sku', 'ACME-PHONE-X');
    }

    public function test_internal_can_bulk_fetch_products(): void
    {
        $productId = (string) Product::query()->where('sku', 'ACME-PHONE-X')->value('id');

        $this->getJson('/internal/v1/products/bulk?ids[]='.$productId)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $productId);
    }
}
