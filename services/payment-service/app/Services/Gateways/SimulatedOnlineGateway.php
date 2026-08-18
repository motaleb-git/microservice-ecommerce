<?php

declare(strict_types=1);

namespace App\Services\Gateways;

use App\Models\Payment;
use Illuminate\Support\Str;

/**
 * Simulated online gateways (Stripe / PayPal / SSLCommerz) for local development.
 * Real SDK integration can replace this without changing PaymentService.
 */
final class SimulatedOnlineGateway implements PaymentGateway
{
    public function __construct(
        private readonly string $gateway,
    ) {}

    public function initiate(Payment $payment): GatewayResult
    {
        $gatewayPaymentId = strtoupper($this->gateway).'_'.Str::upper(Str::random(16));

        return GatewayResult::success(
            gatewayPaymentId: $gatewayPaymentId,
            checkoutUrl: rtrim((string) config('payments.checkout_base_url'), '/').'/'.$this->gateway.'/'.$gatewayPaymentId,
            raw: [
                'simulated' => true,
                'gateway' => $this->gateway,
                'status' => 'requires_action',
            ],
        );
    }

    public function verify(Payment $payment): GatewayResult
    {
        $shouldFail = (bool) config('payments.simulate_failures', false)
            || str_contains((string) $payment->gateway_payment_id, 'FAIL');

        if ($shouldFail) {
            return GatewayResult::failure(
                errorCode: 'card_declined',
                errorMessage: 'Simulated payment decline.',
                gatewayPaymentId: (string) $payment->gateway_payment_id,
                raw: ['simulated' => true, 'status' => 'failed'],
            );
        }

        return GatewayResult::success(
            gatewayPaymentId: (string) $payment->gateway_payment_id,
            gatewayTransactionId: 'TXN_'.Str::upper(Str::random(12)),
            raw: ['simulated' => true, 'status' => 'succeeded'],
        );
    }

    public function refund(Payment $payment, float $amount, string $reason): GatewayResult
    {
        return GatewayResult::success(
            gatewayPaymentId: (string) $payment->gateway_payment_id,
            gatewayTransactionId: 'REF_'.Str::upper(Str::random(12)),
            raw: [
                'simulated' => true,
                'amount' => $amount,
                'reason' => $reason,
                'status' => 'succeeded',
            ],
        );
    }

    public function validateWebhookSignature(array $payload, ?string $signature): bool
    {
        $secret = (string) config('payments.webhooks.'.$this->gateway.'_secret', 'local-webhook-secret');

        if ($signature === null || $signature === '') {
            return false;
        }

        // Local/dev: accept matching shared secret or HMAC of payload.
        if (hash_equals($secret, $signature)) {
            return true;
        }

        $expected = hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), $secret);

        return hash_equals($expected, $signature);
    }
}
