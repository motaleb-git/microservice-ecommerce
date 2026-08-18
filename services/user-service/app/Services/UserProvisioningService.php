<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Preference;
use App\Models\ProcessedEvent;
use App\Models\Profile;
use Illuminate\Support\Facades\DB;

final class UserProvisioningService
{
    /**
     * @param  array{user_id: string, email: string, name?: string, event_id?: string}  $payload
     */
    public function provisionFromRegistration(array $payload): Profile
    {
        if (isset($payload['event_id']) && ProcessedEvent::query()->where('event_id', $payload['event_id'])->exists()) {
            return Profile::query()->where('auth_user_id', $payload['user_id'])->firstOrFail();
        }

        return DB::transaction(function () use ($payload): Profile {
            $profile = Profile::query()->firstOrCreate(
                ['auth_user_id' => $payload['user_id']],
                [
                    'name' => $payload['name'] ?? 'Customer',
                    'email' => $payload['email'],
                ],
            );

            Preference::query()->firstOrCreate(
                ['auth_user_id' => $payload['user_id']],
                [
                    'language' => 'en',
                    'currency' => 'USD',
                    'notification_email' => true,
                    'notification_sms' => false,
                    'notification_push' => true,
                ],
            );

            if (isset($payload['event_id'])) {
                ProcessedEvent::query()->create([
                    'event_id' => $payload['event_id'],
                    'event_name' => 'UserRegistered',
                    'processed_at' => now(),
                ]);
            }

            return $profile->load('preference');
        });
    }
}
