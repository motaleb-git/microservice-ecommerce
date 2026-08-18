<?php

declare(strict_types=1);

namespace App\Services\Clients;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class InventoryClient
{
    /**
     * @param  list<array{sku: string, quantity: int}>  $items
     */
    public function reserve(string $orderId, array $items): string
    {
        try {
            $response = Http::timeout(5)->post((string) config('orders.inventory.reserve_url'), [
                'order_id' => $orderId,
                'items' => $items,
            ]);

            if (! $response->successful()) {
                throw new UnprocessableEntityHttpException('Unable to reserve stock.');
            }

            return (string) ($response->json('data.id') ?? '');
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'Inventory service unavailable.');
        }
    }

    public function release(string $orderId, string $reason = 'order_cancelled'): void
    {
        try {
            $response = Http::timeout(5)->post((string) config('orders.inventory.release_url'), [
                'order_id' => $orderId,
                'reason' => $reason,
            ]);

            if (! $response->successful()) {
                throw new UnprocessableEntityHttpException('Unable to release stock reservation.');
            }
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'Inventory service unavailable.');
        }
    }
}
