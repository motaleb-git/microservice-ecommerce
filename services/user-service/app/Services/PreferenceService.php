<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Preference;

final class PreferenceService
{
    public function getOrCreate(string $authUserId): Preference
    {
        return Preference::query()->firstOrCreate(
            ['auth_user_id' => $authUserId],
            [
                'language' => 'en',
                'currency' => 'USD',
                'notification_email' => true,
                'notification_sms' => false,
                'notification_push' => true,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(string $authUserId, array $data): Preference
    {
        $preference = $this->getOrCreate($authUserId);
        $preference->update($data);

        return $preference->fresh();
    }
}
