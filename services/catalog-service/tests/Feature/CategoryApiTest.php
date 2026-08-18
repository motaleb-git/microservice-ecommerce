<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_public_can_list_categories(): void
    {
        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Electronics')
            ->assertJsonPath('data.0.children.0.name', 'Phones');
    }

    public function test_admin_can_create_and_update_category(): void
    {
        $create = $this->actingAsAdmin()
            ->postJson('/api/v1/categories', [
                'name' => 'Wearables',
                'description' => 'Watches and bands',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Wearables');

        $id = $create->json('data.id');

        $this->actingAsAdmin()
            ->putJson('/api/v1/categories/'.$id, [
                'name' => 'Wearables Updated',
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Wearables Updated');
    }

    public function test_customer_cannot_create_category(): void
    {
        $this->actingAsCustomer()
            ->postJson('/api/v1/categories', ['name' => 'Nope'])
            ->assertForbidden();
    }
}
