<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Preference;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PreferenceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_and_update_preferences(): void
    {
        $userId = (string) Str::uuid();

        Profile::query()->create([
            'auth_user_id' => $userId,
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
        ]);

        Preference::query()->create([
            'auth_user_id' => $userId,
            'language' => 'en',
            'currency' => 'USD',
            'notification_email' => true,
            'notification_sms' => false,
            'notification_push' => true,
        ]);

        $this->actingAsAuthUser($userId, 'jane@example.com')
            ->getJson('/api/v1/users/me/preferences')
            ->assertOk()
            ->assertJsonPath('data.currency', 'USD');

        $this->actingAsAuthUser($userId, 'jane@example.com')
            ->putJson('/api/v1/users/me/preferences', [
                'language' => 'bn',
                'currency' => 'BDT',
                'notification_sms' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.language', 'bn')
            ->assertJsonPath('data.currency', 'BDT')
            ->assertJsonPath('data.notification_sms', true);
    }
}
