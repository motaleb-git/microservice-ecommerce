<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_and_update_profile(): void
    {
        $userId = (string) Str::uuid();

        Profile::query()->create([
            'auth_user_id' => $userId,
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
        ]);

        $this->actingAsAuthUser($userId, 'jane@example.com')
            ->getJson('/api/v1/users/me')
            ->assertOk()
            ->assertJsonPath('data.name', 'Jane Doe');

        $this->actingAsAuthUser($userId, 'jane@example.com')
            ->putJson('/api/v1/users/me', [
                'name' => 'Jane Updated',
                'phone' => '+8801700000000',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Jane Updated')
            ->assertJsonPath('data.phone', '+8801700000000');
    }

    public function test_user_can_update_avatar_url(): void
    {
        $userId = (string) Str::uuid();

        Profile::query()->create([
            'auth_user_id' => $userId,
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
        ]);

        $this->actingAsAuthUser($userId, 'jane@example.com')
            ->postJson('/api/v1/users/me/avatar', [
                'avatar_url' => 'https://cdn.example.com/avatars/jane.jpg',
            ])
            ->assertOk()
            ->assertJsonPath('data.avatar_url', 'https://cdn.example.com/avatars/jane.jpg');
    }
}
