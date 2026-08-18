<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AddressApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_manage_addresses(): void
    {
        $userId = (string) Str::uuid();

        Profile::query()->create([
            'auth_user_id' => $userId,
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
        ]);

        $createResponse = $this->actingAsAuthUser($userId, 'jane@example.com')
            ->postJson('/api/v1/users/me/addresses', [
                'type' => Address::TYPE_SHIPPING,
                'first_name' => 'Jane',
                'last_name' => 'Doe',
                'address_line_1' => '123 Main Street',
                'city' => 'Dhaka',
                'postal_code' => '1207',
                'country' => 'BD',
                'is_default' => true,
            ]);

        $createResponse->assertCreated();
        $addressId = (string) $createResponse->json('data.id');

        $this->actingAsAuthUser($userId, 'jane@example.com')
            ->getJson('/api/v1/users/me/addresses')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAsAuthUser($userId, 'jane@example.com')
            ->putJson('/api/v1/users/me/addresses/'.$addressId, [
                'city' => 'Chittagong',
            ])
            ->assertOk()
            ->assertJsonPath('data.city', 'Chittagong');
    }

    public function test_internal_endpoint_returns_default_shipping_address(): void
    {
        $userId = (string) Str::uuid();

        Address::query()->create([
            'auth_user_id' => $userId,
            'type' => Address::TYPE_SHIPPING,
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'address_line_1' => '123 Main Street',
            'city' => 'Dhaka',
            'postal_code' => '1207',
            'country' => 'BD',
            'is_default' => true,
        ]);

        $this->getJson('/internal/v1/users/'.$userId.'/addresses/default')
            ->assertOk()
            ->assertJsonPath('data.city', 'Dhaka');
    }
}
