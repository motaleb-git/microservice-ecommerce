<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BrandApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_public_can_list_brands(): void
    {
        $this->getJson('/api/v1/brands')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Acme');
    }

    public function test_admin_can_create_update_and_delete_brand(): void
    {
        $create = $this->actingAsAdmin()
            ->postJson('/api/v1/brands', [
                'name' => 'Northline Tools',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Northline Tools');

        $id = $create->json('data.id');

        $this->actingAsAdmin()
            ->putJson('/api/v1/brands/'.$id, [
                'name' => 'Northline Gear',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Northline Gear');

        $this->actingAsAdmin()
            ->deleteJson('/api/v1/brands/'.$id)
            ->assertOk();
    }
}
