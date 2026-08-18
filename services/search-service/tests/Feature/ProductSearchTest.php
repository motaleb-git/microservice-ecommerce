<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ProductSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_can_bulk_index_and_search_products(): void
    {
        $phoneId = (string) Str::uuid();
        $caseId = (string) Str::uuid();
        $categoryId = (string) Str::uuid();
        $brandId = (string) Str::uuid();

        $this->postJson('/internal/v1/index/products', [
            'products' => [
                [
                    'id' => $phoneId,
                    'name' => 'Acme Phone X',
                    'sku' => 'ACME-PHONE-X',
                    'price' => 699.99,
                    'status' => 'active',
                    'description' => 'Flagship smartphone',
                    'category_id' => $categoryId,
                    'brand_id' => $brandId,
                    'rating' => 4.8,
                    'tags' => ['phone', '5g'],
                    'featured' => true,
                ],
                [
                    'id' => $caseId,
                    'name' => 'Acme Phone Case',
                    'sku' => 'ACME-CASE',
                    'price' => 19.99,
                    'status' => 'active',
                    'description' => 'Protective case',
                    'category_id' => $categoryId,
                    'brand_id' => $brandId,
                    'rating' => 4.2,
                    'tags' => ['accessory'],
                    'featured' => false,
                ],
            ],
        ])
            ->assertStatus(202)
            ->assertJsonPath('data.indexed', 2);

        $this->getJson('/api/v1/search/products?q=phone&sort=price_desc')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $phoneId);

        $this->getJson('/api/v1/search/products?q=phone&min_price=100')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.sku', 'ACME-PHONE-X');

        $this->getJson('/api/v1/search/products?category_id='.$categoryId)
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_autocomplete_and_suggestions(): void
    {
        $this->postJson('/internal/v1/index/products', [
            'products' => [[
                'id' => (string) Str::uuid(),
                'name' => 'Acme Laptop Pro',
                'sku' => 'ACME-LAPTOP',
                'price' => 1299.00,
                'status' => 'active',
                'description' => 'Powerful laptop',
            ]],
        ])->assertStatus(202);

        $this->getJson('/api/v1/search/autocomplete?q=acme')
            ->assertOk()
            ->assertJsonPath('data.0', 'Acme Laptop Pro');

        $this->getJson('/api/v1/search/suggestions?q=laptop')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_inactive_products_are_excluded_from_search(): void
    {
        $this->postJson('/internal/v1/index/products', [
            'products' => [[
                'id' => (string) Str::uuid(),
                'name' => 'Draft Gadget',
                'sku' => 'DRAFT-1',
                'price' => 10,
                'status' => 'inactive',
            ]],
        ])->assertStatus(202);

        $this->getJson('/api/v1/search/products?q=gadget')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_product_events_index_and_delete_idempotently(): void
    {
        $productId = (string) Str::uuid();
        $eventId = (string) Str::uuid();

        $created = [
            'event' => 'ProductCreated',
            'event_id' => $eventId,
            'data' => [
                'product_id' => $productId,
                'name' => 'Event Phone',
                'sku' => 'EVT-PHONE',
                'price' => 499.00,
                'status' => 'active',
            ],
        ];

        $this->postJson('/internal/v1/events/consume', $created)
            ->assertStatus(202)
            ->assertJsonPath('data.action', 'indexed');

        $this->postJson('/internal/v1/events/consume', $created)
            ->assertStatus(202)
            ->assertJsonPath('data.action', 'duplicate');

        $this->getJson('/api/v1/search/products?q=Event')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->postJson('/internal/v1/events/consume', [
            'event' => 'ProductDeleted',
            'event_id' => (string) Str::uuid(),
            'data' => [
                'product_id' => $productId,
                'sku' => 'EVT-PHONE',
            ],
        ])
            ->assertStatus(202)
            ->assertJsonPath('data.action', 'deleted');

        $this->getJson('/api/v1/search/products?q=Event')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_delete_index_endpoint(): void
    {
        $productId = (string) Str::uuid();

        $this->postJson('/internal/v1/index/products', [
            'products' => [[
                'id' => $productId,
                'name' => 'Temp Product',
                'sku' => 'TEMP-1',
                'price' => 5,
                'status' => 'active',
            ]],
        ])->assertStatus(202);

        $this->deleteJson('/internal/v1/index/products/'.$productId)
            ->assertOk();

        $this->getJson('/api/v1/search/products?q=Temp')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }
}
