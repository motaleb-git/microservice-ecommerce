<?php

declare(strict_types=1);

namespace App\Services\Clients;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class InventoryClient
{
    public function isAvailable(string $sku, int $quantity): bool
    {
        try {
            $response = Http::timeout(5)->get((string) config('cart.inventory.check_url'), [
                'sku' => $sku,
                'quantity' => $quantity,
            ]);

            if (! $response->successful()) {
                throw new UnprocessableEntityHttpException('Unable to verify stock availability.');
            }

            return (bool) ($response->json('data.is_available') ?? false);
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'Inventory service unavailable.');
        }
    }
}
