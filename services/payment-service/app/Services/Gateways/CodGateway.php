<?php

declare(strict_types=1);

namespace App\Services\Gateways;

use App\Models\Payment;
use Illuminate\Support\Str;

final class CodGateway implements PaymentGateway
{
    public function initiate(Payment $payment): GatewayResult
    {
        return GatewayResult::success(
            gatewayPaymentId: 'COD_'.Str::upper(Str::random(12)),
            raw: [
                'simulated' => true,
                'gateway' => 'cod',
                'status' => 'pending_collection',
            ],
        );
    }

    public function verify(Payment $payment): GatewayResult
    {
        return GatewayResult::success(
            gatewayPaymentId: (string) $payment->gateway_payment_id,
            gatewayTransactionId: 'COD_TXN_'.Str::upper(Str::random(10)),
            raw: [
                'simulated' => true,
                'status' => 'collected',
            ],
        );
    }

    public function refund(Payment $payment, float $amount, string $reason): GatewayResult
    {
        return GatewayResult::success(
            gatewayPaymentId: (string) $payment->gateway_payment_id,
            gatewayTransactionId: 'COD_REF_'.Str::upper(Str::random(10)),
            raw: [
                'simulated' => true,
                'amount' => $amount,
                'reason' => $reason,
            ],
        );
    }

    public function validateWebhookSignature(array $payload, ?string $signature): bool
    {
        return false;
    }
}
