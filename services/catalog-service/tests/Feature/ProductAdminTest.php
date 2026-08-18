<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProductAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_admin_can_create_product(): void
    {
        $category = Category::query()->where('slug', 'phones')->firstOrFail();
        $brand = Brand::query()->where('slug', 'acme')->firstOrFail();

        $this->actingAsAdmin()
            ->postJson('/api/v1/products', [
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'name' => 'Acme Buds Pro',
                'sku' => 'ACME-BUDS-PRO',
                'price' => 149.99,
                'status' => Product::STATUS_ACTIVE,
                'images' => [
                    ['url' => 'https://cdn.example.com/products/acme-buds-pro.jpg'],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Acme Buds Pro');

        $this->assertDatabaseHas('products', [
            'sku' => 'ACME-BUDS-PRO',
            'status' => Product::STATUS_ACTIVE,
        ]);
    }

    public function test_customer_cannot_create_product(): void
    {
        $this->actingAsCustomer()
            ->postJson('/api/v1/products', [
                'name' => 'Blocked Product',
                'sku' => 'BLOCKED-001',
                'price' => 10,
            ])
            ->assertForbidden();
    }

    public function test_admin_can_delete_product(): void
    {
        $productId = (string) Product::query()->where('sku', 'ACME-PHONE-X')->value('id');

        $this->actingAsAdmin()
            ->deleteJson('/api/v1/products/'.$productId)
            ->assertOk();

        $this->assertSoftDeleted('products', ['id' => $productId]);
    }
}
