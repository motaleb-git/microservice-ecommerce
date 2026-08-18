<?php

declare(strict_types=1);

namespace App\Services\Clients;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class OrderClient
{
    /**
     * @return array{verified: bool, order_id: string|null}
     */
    public function findVerifiedPurchase(string $userId, string $productId): array
    {
        try {
            $response = Http::timeout(5)->get(
                rtrim((string) config('reviews.order.user_orders_url'), '/').'/'.$userId.'/orders',
                ['product_id' => $productId, 'status' => 'DELIVERED'],
            );

            if (! $response->successful()) {
                return ['verified' => false, 'order_id' => null];
            }

            $orders = (array) ($response->json('data') ?? []);

            foreach ($orders as $order) {
                $items = (array) ($order['items'] ?? []);
                foreach ($items as $item) {
                    if ((string) ($item['product_id'] ?? '') === $productId) {
                        return [
                            'verified' => true,
                            'order_id' => isset($order['id']) ? (string) $order['id'] : null,
                        ];
                    }
                }
            }

            return ['verified' => false, 'order_id' => null];
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'Order service unavailable.');
        }
    }
}
