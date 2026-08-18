<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Profile;

final class ProfileService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Profile $profile, array $data): Profile
    {
        $profile->update([
            'name' => $data['name'] ?? $profile->name,
            'phone' => $data['phone'] ?? $profile->phone,
        ]);

        return $profile->fresh();
    }

    public function updateAvatar(Profile $profile, string $avatarUrl): Profile
    {
        $profile->update(['avatar_url' => $avatarUrl]);

        return $profile->fresh();
    }
}
