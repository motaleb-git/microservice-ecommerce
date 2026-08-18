<?php

declare(strict_types=1);

namespace App\Services\Clients;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class CatalogClient
{
    /**
     * @return array{sku: string, price: float}
     */
    public function fetchPrice(string $productId, ?string $variantId = null): array
    {
        try {
            $response = Http::timeout(5)->get(
                rtrim((string) config('orders.catalog.price_url'), '/').'/'.$productId.'/price',
                array_filter(['variant_id' => $variantId]),
            );

            if (! $response->successful()) {
                throw new UnprocessableEntityHttpException('Unable to verify product price.');
            }

            $data = (array) ($response->json('data') ?? []);

            return [
                'sku' => (string) ($data['sku'] ?? ''),
                'price' => (float) ($data['price'] ?? 0),
            ];
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'Catalog service unavailable.');
        }
    }
}
