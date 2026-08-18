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
     * @return array{product_id: string, sku: string, name: string, price: float, compare_at_price: float|null, currency: string, variant_id?: string}
     */
    public function fetchPrice(string $productId, ?string $variantId = null): array
    {
        $url = rtrim((string) config('cart.catalog.product_url'), '/').'/'.$productId.'/price';

        try {
            $response = Http::timeout(5)->get($url, array_filter([
                'variant_id' => $variantId,
            ]));

            if (! $response->successful()) {
                throw new UnprocessableEntityHttpException('Product is unavailable.');
            }

            $data = (array) ($response->json('data') ?? []);

            $productResponse = Http::timeout(5)->get(
                rtrim((string) config('cart.catalog.product_url'), '/').'/'.$productId,
            );

            $productData = $productResponse->successful()
                ? (array) ($productResponse->json('data') ?? [])
                : [];

            return [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'sku' => (string) ($data['sku'] ?? ''),
                'name' => (string) ($productData['name'] ?? 'Product'),
                'price' => (float) ($data['price'] ?? 0),
                'compare_at_price' => isset($data['compare_at_price']) ? (float) $data['compare_at_price'] : null,
                'currency' => (string) ($data['currency'] ?? config('cart.currency', 'USD')),
            ];
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'Catalog service unavailable.');
        }
    }
}
