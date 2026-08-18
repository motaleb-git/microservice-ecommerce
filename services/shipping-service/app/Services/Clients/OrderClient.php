<?php

declare(strict_types=1);

namespace App\Services\Clients;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class OrderClient
{
    /**
     * @return array<string, mixed>
     */
    public function fetchOrder(string $orderId): array
    {
        try {
            $response = Http::timeout(5)->get(
                rtrim((string) config('shipping.order.show_url'), '/').'/'.$orderId,
            );

            if ($response->status() === 404) {
                throw new NotFoundHttpException('Order not found.');
            }

            if (! $response->successful()) {
                throw new UnprocessableEntityHttpException('Unable to fetch order for shipment.');
            }

            return (array) ($response->json('data') ?? []);
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'Order service unavailable.');
        }
    }

    public function updateStatus(string $orderId, string $status, ?string $note = null): void
    {
        try {
            $response = Http::timeout(5)->patch(
                rtrim((string) config('shipping.order.status_url'), '/').'/'.$orderId.'/status',
                array_filter([
                    'status' => $status,
                    'note' => $note,
                ], fn ($value) => $value !== null),
            );

            if (! $response->successful()) {
                throw new UnprocessableEntityHttpException('Unable to update order status.');
            }
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'Order service unavailable.');
        }
    }
}
