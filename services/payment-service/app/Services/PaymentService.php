<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\PaymentCreated;
use App\Events\PaymentFailed;
use App\Events\PaymentSucceeded;
use App\Events\RefundCreated;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Transaction;
use App\Models\WebhookLog;
use App\Services\Clients\OrderClient;
use App\Services\Gateways\GatewayFactory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class PaymentService
{
    public function __construct(
        private readonly OrderClient $orderClient,
        private readonly GatewayFactory $gatewayFactory,
    ) {}

    /**
     * @param  array{order_id: string, gateway: string}  $payload
     */
    public function create(string $userId, array $payload, ?string $idempotencyKey = null): Payment
    {
        if ($idempotencyKey !== null) {
            $existing = Payment::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                return $existing->load(['transactions', 'refunds']);
            }
        }

        return DB::transaction(function () use ($userId, $payload, $idempotencyKey): Payment {
            $order = $this->orderClient->fetchOrder($payload['order_id']);

            if ((string) ($order['user_id'] ?? '') !== $userId) {
                throw new UnprocessableEntityHttpException('Order does not belong to the authenticated user.');
            }

            $orderStatus = (string) ($order['status'] ?? '');
            if (! in_array($orderStatus, ['PAYMENT_PENDING', 'PENDING'], true)) {
                throw new UnprocessableEntityHttpException('Order is not awaiting payment.');
            }

            $existingSucceeded = Payment::query()
                ->where('order_id', $payload['order_id'])
                ->where('status', Payment::STATUS_SUCCEEDED)
                ->exists();

            if ($existingSucceeded) {
                throw new ConflictHttpException('Order already has a successful payment.');
            }

            $amount = round((float) ($order['total'] ?? 0), 2);
            if ($amount <= 0) {
                throw new UnprocessableEntityHttpException('Order total must be greater than zero.');
            }

            $payment = Payment::query()->create([
                'id' => (string) str()->uuid(),
                'order_id' => (string) $payload['order_id'],
                'user_id' => $userId,
                'gateway' => $payload['gateway'],
                'status' => Payment::STATUS_PENDING,
                'amount' => $amount,
                'currency' => (string) ($order['currency'] ?? 'USD'),
                'idempotency_key' => $idempotencyKey,
            ]);

            $gateway = $this->gatewayFactory->make($payment->gateway);
            $result = $gateway->initiate($payment);

            if (! $result->success) {
                $payment->update([
                    'status' => Payment::STATUS_FAILED,
                    'failure_reason' => $result->errorMessage,
                ]);

                Transaction::query()->create([
                    'payment_id' => $payment->id,
                    'type' => Transaction::TYPE_CHARGE,
                    'status' => Transaction::STATUS_FAILED,
                    'amount' => $payment->amount,
                    'error_code' => $result->errorCode,
                    'error_message' => $result->errorMessage,
                    'raw_response' => $result->raw,
                ]);

                PaymentFailed::dispatch($payment->fresh(), (string) $result->errorMessage, $result->errorCode);

                return $payment->fresh(['transactions', 'refunds']);
            }

            $payment->update([
                'status' => Payment::STATUS_PROCESSING,
                'gateway_payment_id' => $result->gatewayPaymentId,
                'checkout_url' => $result->checkoutUrl,
            ]);

            Transaction::query()->create([
                'payment_id' => $payment->id,
                'type' => Transaction::TYPE_CHARGE,
                'status' => Transaction::STATUS_PENDING,
                'amount' => $payment->amount,
                'gateway_transaction_id' => $result->gatewayTransactionId,
                'raw_response' => $result->raw,
            ]);

            $payment = $payment->fresh(['transactions', 'refunds']);

            PaymentCreated::dispatch($payment);

            return $payment;
        });
    }

    /**
     * Internal create used by order-service (user_id comes from order).
     *
     * @param  array{order_id: string, gateway: string, user_id?: string}  $payload
     */
    public function createInternal(array $payload, ?string $idempotencyKey = null): Payment
    {
        $order = $this->orderClient->fetchOrder($payload['order_id']);
        $userId = (string) ($payload['user_id'] ?? $order['user_id'] ?? '');

        if ($userId === '') {
            throw new UnprocessableEntityHttpException('Unable to resolve payment user.');
        }

        return $this->create($userId, [
            'order_id' => $payload['order_id'],
            'gateway' => $payload['gateway'],
        ], $idempotencyKey);
    }

    public function findForUser(string $userId, string $paymentId): Payment
    {
        return Payment::query()
            ->with(['transactions', 'refunds'])
            ->where('user_id', $userId)
            ->findOrFail($paymentId);
    }

    public function find(string $paymentId): Payment
    {
        return Payment::query()
            ->with(['transactions', 'refunds'])
            ->findOrFail($paymentId);
    }

    public function paginateForUser(string $userId, int $perPage = 20): LengthAwarePaginator
    {
        return Payment::query()
            ->with('transactions')
            ->where('user_id', $userId)
            ->latest()
            ->paginate(min(max($perPage, 1), 100));
    }

    public function verify(string $userId, string $paymentId): Payment
    {
        return DB::transaction(function () use ($userId, $paymentId): Payment {
            $payment = Payment::query()->lockForUpdate()->where('user_id', $userId)->findOrFail($paymentId);

            if ($payment->status === Payment::STATUS_SUCCEEDED) {
                return $payment->load(['transactions', 'refunds']);
            }

            if (! in_array($payment->status, [Payment::STATUS_PENDING, Payment::STATUS_PROCESSING], true)) {
                throw new ConflictHttpException('Payment cannot be verified in its current status.');
            }

            $gateway = $this->gatewayFactory->make($payment->gateway);
            $result = $gateway->verify($payment);

            Transaction::query()->create([
                'payment_id' => $payment->id,
                'type' => Transaction::TYPE_VERIFY,
                'status' => $result->success ? Transaction::STATUS_SUCCEEDED : Transaction::STATUS_FAILED,
                'amount' => $payment->amount,
                'gateway_transaction_id' => $result->gatewayTransactionId,
                'error_code' => $result->errorCode,
                'error_message' => $result->errorMessage,
                'raw_response' => $result->raw,
            ]);

            if ($result->success) {
                return $this->markSucceeded($payment, (string) $result->gatewayTransactionId);
            }

            return $this->markFailed($payment, (string) $result->errorMessage, $result->errorCode);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(string $gateway, array $payload, ?string $signature): WebhookLog
    {
        $gatewayDriver = $this->gatewayFactory->make($gateway);
        $signatureValid = $gatewayDriver->validateWebhookSignature($payload, $signature);

        $log = WebhookLog::query()->create([
            'gateway' => $gateway,
            'event_type' => (string) ($payload['type'] ?? $payload['event_type'] ?? 'unknown'),
            'external_id' => isset($payload['id']) ? (string) $payload['id'] : null,
            'payload' => $payload,
            'signature' => $signature,
            'signature_valid' => $signatureValid,
            'processing_status' => WebhookLog::STATUS_RECEIVED,
        ]);

        if (! $signatureValid) {
            $log->update([
                'processing_status' => WebhookLog::STATUS_FAILED,
                'processing_error' => 'Invalid webhook signature.',
            ]);

            return $log->fresh();
        }

        try {
            $gatewayPaymentId = (string) ($payload['gateway_payment_id']
                ?? $payload['data']['object']['id']
                ?? $payload['payment_id']
                ?? '');

            if ($gatewayPaymentId === '') {
                $log->update([
                    'processing_status' => WebhookLog::STATUS_IGNORED,
                    'processing_error' => 'Missing gateway payment identifier.',
                ]);

                return $log->fresh();
            }

            $payment = Payment::query()
                ->where('gateway', $gateway)
                ->where('gateway_payment_id', $gatewayPaymentId)
                ->first();

            if ($payment === null) {
                $log->update([
                    'processing_status' => WebhookLog::STATUS_IGNORED,
                    'processing_error' => 'Payment not found for webhook.',
                ]);

                return $log->fresh();
            }

            $status = strtolower((string) ($payload['status'] ?? $payload['data']['object']['status'] ?? ''));

            DB::transaction(function () use ($payment, $status, $payload): void {
                $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

                if ($locked->status === Payment::STATUS_SUCCEEDED || $locked->status === Payment::STATUS_FAILED) {
                    return;
                }

                if (in_array($status, ['succeeded', 'paid', 'completed', 'success'], true)) {
                    $txnId = (string) ($payload['transaction_id'] ?? $payload['data']['object']['balance_transaction'] ?? 'WH_'.str()->uuid());
                    $this->markSucceeded($locked, $txnId);

                    return;
                }

                if (in_array($status, ['failed', 'declined', 'canceled', 'cancelled'], true)) {
                    $reason = (string) ($payload['failure_reason'] ?? $payload['reason'] ?? 'Payment failed via webhook.');
                    $this->markFailed($locked, $reason, isset($payload['error_code']) ? (string) $payload['error_code'] : null);
                }
            });

            $log->update(['processing_status' => WebhookLog::STATUS_PROCESSED]);
        } catch (\Throwable $exception) {
            $log->update([
                'processing_status' => WebhookLog::STATUS_FAILED,
                'processing_error' => $exception->getMessage(),
            ]);
        }

        return $log->fresh();
    }

    /**
     * @param  array{payment_id: string, amount?: float|null, reason?: string|null}  $payload
     */
    public function refund(array $payload, ?string $idempotencyKey = null): Refund
    {
        if ($idempotencyKey !== null) {
            $existing = Refund::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($payload, $idempotencyKey): Refund {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payload['payment_id']);

            if ($payment->status !== Payment::STATUS_SUCCEEDED && $payment->status !== Payment::STATUS_PARTIALLY_REFUNDED) {
                throw new ConflictHttpException('Only successful payments can be refunded.');
            }

            $amount = isset($payload['amount'])
                ? round((float) $payload['amount'], 2)
                : (float) $payment->amount;

            if ($amount <= 0 || $amount > (float) $payment->amount) {
                throw new UnprocessableEntityHttpException('Invalid refund amount.');
            }

            $alreadyRefunded = (float) Refund::query()
                ->where('payment_id', $payment->id)
                ->where('status', Refund::STATUS_SUCCEEDED)
                ->sum('amount');

            if (($alreadyRefunded + $amount) > ((float) $payment->amount + 0.0001)) {
                throw new UnprocessableEntityHttpException('Refund amount exceeds remaining refundable balance.');
            }

            $gateway = $this->gatewayFactory->make($payment->gateway);
            $result = $gateway->refund($payment, $amount, (string) ($payload['reason'] ?? 'requested'));

            $refund = Refund::query()->create([
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'amount' => $amount,
                'currency' => $payment->currency,
                'status' => $result->success ? Refund::STATUS_SUCCEEDED : Refund::STATUS_FAILED,
                'reason' => $payload['reason'] ?? null,
                'gateway_refund_id' => $result->gatewayTransactionId,
                'idempotency_key' => $idempotencyKey,
            ]);

            Transaction::query()->create([
                'payment_id' => $payment->id,
                'type' => Transaction::TYPE_REFUND,
                'status' => $result->success ? Transaction::STATUS_SUCCEEDED : Transaction::STATUS_FAILED,
                'amount' => $amount,
                'gateway_transaction_id' => $result->gatewayTransactionId,
                'error_code' => $result->errorCode,
                'error_message' => $result->errorMessage,
                'raw_response' => $result->raw,
            ]);

            if (! $result->success) {
                throw new UnprocessableEntityHttpException($result->errorMessage ?: 'Refund failed.');
            }

            $totalRefunded = $alreadyRefunded + $amount;
            $payment->update([
                'status' => $totalRefunded >= (float) $payment->amount
                    ? Payment::STATUS_REFUNDED
                    : Payment::STATUS_PARTIALLY_REFUNDED,
            ]);

            RefundCreated::dispatch($refund);

            try {
                $this->orderClient->updateStatus(
                    $payment->order_id,
                    'REFUNDED',
                    'Refund processed: '.$refund->id,
                );
            } catch (\Throwable) {
                // Order update is best-effort until RabbitMQ consumers land in Phase 18.
            }

            return $refund;
        });
    }

    private function markSucceeded(Payment $payment, string $transactionId): Payment
    {
        $payment->update([
            'status' => Payment::STATUS_SUCCEEDED,
            'paid_at' => now(),
            'failure_reason' => null,
        ]);

        $payment = $payment->fresh(['transactions', 'refunds']);

        PaymentSucceeded::dispatch($payment, $transactionId);

        try {
            $this->orderClient->updateStatus($payment->order_id, 'PAID', 'Payment succeeded.');
        } catch (\Throwable) {
            // Best-effort sync until event bus is wired.
        }

        return $payment;
    }

    private function markFailed(Payment $payment, string $reason, ?string $errorCode = null): Payment
    {
        $payment->update([
            'status' => Payment::STATUS_FAILED,
            'failure_reason' => $reason,
        ]);

        $payment = $payment->fresh(['transactions', 'refunds']);

        PaymentFailed::dispatch($payment, $reason, $errorCode);

        try {
            $this->orderClient->updateStatus($payment->order_id, 'CANCELLED', 'Payment failed: '.$reason);
        } catch (\Throwable) {
            // Best-effort sync until event bus is wired.
        }

        return $payment;
    }
}
