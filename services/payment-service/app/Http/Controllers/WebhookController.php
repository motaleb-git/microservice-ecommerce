<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\PaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class WebhookController
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    public function stripe(Request $request): Response
    {
        return $this->handle('stripe', $request);
    }

    public function paypal(Request $request): Response
    {
        return $this->handle('paypal', $request);
    }

    public function sslcommerz(Request $request): Response
    {
        return $this->handle('sslcommerz', $request);
    }

    private function handle(string $gateway, Request $request): Response
    {
        $signature = $request->headers->get('X-Webhook-Signature')
            ?? $request->headers->get('Stripe-Signature');

        $log = $this->paymentService->handleWebhook(
            $gateway,
            $request->all(),
            $signature,
        );

        $status = $log->signature_valid ? 200 : 401;

        return ApiResponse::success([
            'webhook_log_id' => $log->id,
            'processing_status' => $log->processing_status,
            'signature_valid' => $log->signature_valid,
        ], 'Webhook received.', null, $status);
    }
}
