<?php

declare(strict_types=1);

namespace App\Services\Clients;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class CatalogClient
{
    public function productExists(string $productId): bool
    {
        try {
            $response = Http::timeout(5)->get(
                rtrim((string) config('reviews.catalog.product_url'), '/').'/'.$productId,
            );

            if ($response->status() === 404) {
                return false;
            }

            if (! $response->successful()) {
                throw new UnprocessableEntityHttpException('Unable to verify product.');
            }

            return true;
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'Catalog service unavailable.');
        }
    }

    public function assertProductExists(string $productId): void
    {
        if (! $this->productExists($productId)) {
            throw new NotFoundHttpException('Product not found.');
        }
    }
}
