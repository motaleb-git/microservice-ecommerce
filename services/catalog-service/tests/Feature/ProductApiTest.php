<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_public_can_list_active_products(): void
    {
        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Acme Phone X');
    }

    public function test_public_can_view_product_detail(): void
    {
        $productId = (string) $this->getJson('/api/v1/products')->json('data.0.id');

        $this->getJson('/api/v1/products/'.$productId)
            ->assertOk()
            ->assertJsonPath('data.sku', 'ACME-PHONE-X')
            ->assertJsonPath('data.category.name', 'Phones');
    }

    public function test_public_can_view_product_by_slug(): void
    {
        $this->getJson('/api/v1/products/acme-phone-x')
            ->assertOk()
            ->assertJsonPath('data.sku', 'ACME-PHONE-X')
            ->assertJsonPath('data.slug', 'acme-phone-x');
    }
}
