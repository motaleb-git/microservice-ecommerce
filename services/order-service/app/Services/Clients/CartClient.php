<?php

declare(strict_types=1);

namespace App\Services\Clients;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class CartClient
{
    /**
     * @return array<string, mixed>
     */
    public function fetchCart(string $cartId): array
    {
        try {
            $response = Http::timeout(5)->get(rtrim((string) config('orders.cart.show_url'), '/').'/'.$cartId);

            if (! $response->successful()) {
                throw new UnprocessableEntityHttpException('Cart is unavailable.');
            }

            return (array) ($response->json('data') ?? []);
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'Cart service unavailable.');
        }
    }

    public function checkout(string $cartId): void
    {
        try {
            $response = Http::timeout(5)->post(rtrim((string) config('orders.cart.checkout_url'), '/').'/'.$cartId.'/checkout');

            if (! $response->successful()) {
                throw new UnprocessableEntityHttpException('Unable to checkout cart.');
            }
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'Cart service unavailable.');
        }
    }
}
