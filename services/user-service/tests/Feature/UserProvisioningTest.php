<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Preference;
use App\Models\Profile;
use App\Services\UserProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class UserProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_provision_creates_profile_and_preferences(): void
    {
        $userId = (string) Str::uuid();

        $response = $this->postJson('/internal/v1/users/provision', [
            'user_id' => $userId,
            'email' => 'jane@example.com',
            'name' => 'Jane Doe',
            'event_id' => (string) Str::uuid(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'jane@example.com');

        $this->assertDatabaseHas('profiles', [
            'auth_user_id' => $userId,
            'email' => 'jane@example.com',
        ]);

        $this->assertDatabaseHas('preferences', [
            'auth_user_id' => $userId,
            'language' => 'en',
            'currency' => 'USD',
        ]);
    }

    public function test_provisioning_is_idempotent_by_event_id(): void
    {
        $service = app(UserProvisioningService::class);
        $eventId = (string) Str::uuid();
        $userId = (string) Str::uuid();

        $service->provisionFromRegistration([
            'user_id' => $userId,
            'email' => 'john@example.com',
            'name' => 'John Doe',
            'event_id' => $eventId,
        ]);

        $service->provisionFromRegistration([
            'user_id' => $userId,
            'email' => 'john@example.com',
            'name' => 'John Doe',
            'event_id' => $eventId,
        ]);

        $this->assertSame(1, Profile::query()->where('auth_user_id', $userId)->count());
        $this->assertSame(1, Preference::query()->where('auth_user_id', $userId)->count());
    }
}
