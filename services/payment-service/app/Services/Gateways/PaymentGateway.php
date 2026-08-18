<?php

declare(strict_types=1);

namespace App\Services\Gateways;

use App\Models\Payment;

interface PaymentGateway
{
    public function initiate(Payment $payment): GatewayResult;

    public function verify(Payment $payment): GatewayResult;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function refund(Payment $payment, float $amount, string $reason): GatewayResult;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function validateWebhookSignature(array $payload, ?string $signature): bool;
}
