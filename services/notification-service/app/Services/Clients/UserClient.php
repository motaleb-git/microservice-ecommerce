<?php

declare(strict_types=1);

namespace App\Services\Clients;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class UserClient
{
    /**
     * @return array{email: string|null, phone: string|null, preferences: array<string, mixed>}
     */
    public function fetchContact(string $userId): array
    {
        try {
            $response = Http::timeout(5)->get(
                rtrim((string) config('notifications.user.profile_url'), '/').'/'.$userId,
            );

            if (! $response->successful()) {
                return [
                    'email' => null,
                    'phone' => null,
                    'preferences' => [
                        'email' => true,
                        'sms' => true,
                        'push' => true,
                        'in_app' => true,
                    ],
                ];
            }

            $data = (array) ($response->json('data') ?? []);
            $preferences = (array) ($data['preferences'] ?? $data['notification_preferences'] ?? []);

            return [
                'email' => isset($data['email']) ? (string) $data['email'] : null,
                'phone' => isset($data['phone']) ? (string) $data['phone'] : (isset($data['mobile']) ? (string) $data['mobile'] : null),
                'preferences' => [
                    'email' => (bool) ($preferences['email'] ?? true),
                    'sms' => (bool) ($preferences['sms'] ?? true),
                    'push' => (bool) ($preferences['push'] ?? true),
                    'in_app' => (bool) ($preferences['in_app'] ?? true),
                ],
            ];
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'User service unavailable.');
        }
    }
}
