<?php

declare(strict_types=1);

namespace App\Services\Clients;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class UserClient
{
    /**
     * @return array<string, mixed>
     */
    public function defaultShippingAddress(string $userId): array
    {
        try {
            $response = Http::timeout(5)->get(
                rtrim((string) config('orders.user.default_address_url'), '/').'/'.$userId.'/addresses/default',
            );

            if (! $response->successful()) {
                throw new UnprocessableEntityHttpException('Default shipping address not found.');
            }

            return (array) ($response->json('data') ?? []);
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'User service unavailable.');
        }
    }
}
