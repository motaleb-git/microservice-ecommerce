<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\UserRegistered;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class ProvisionUserProfile
{
    public function handle(UserRegistered $event): void
    {
        try {
            Http::timeout(5)->post((string) config('user-service.provision_url'), [
                'user_id' => $event->user->id,
                'email' => $event->user->email,
                'name' => $event->user->name,
            ]);
        } catch (ConnectionException $exception) {
            Log::warning('Failed to provision user profile', [
                'user_id' => $event->user->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
