<?php

declare(strict_types=1);

namespace App\Services\Clients;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class CouponClient
{
    /**
     * @return array{valid: bool, discount_amount: float, code: string}
     */
    public function validate(string $code, float $subtotal): array
    {
        try {
            $response = Http::timeout(5)->post((string) config('cart.coupon.validate_url'), [
                'code' => $code,
                'subtotal' => $subtotal,
            ]);

            if (! $response->successful()) {
                throw new UnprocessableEntityHttpException('Coupon is invalid.');
            }

            $data = (array) ($response->json('data') ?? []);

            return [
                'valid' => (bool) ($data['valid'] ?? false),
                'discount_amount' => (float) ($data['discount_amount'] ?? 0),
                'code' => $code,
            ];
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'Coupon service unavailable.');
        }
    }
}
