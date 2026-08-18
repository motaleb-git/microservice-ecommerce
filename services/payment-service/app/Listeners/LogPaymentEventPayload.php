<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\PaymentCreated;
use App\Events\PaymentFailed;
use App\Events\PaymentSucceeded;
use App\Events\RefundCreated;
use App\Messaging\DomainEventPublisher;

final class LogPaymentEventPayload
{
    public function __construct(
        private readonly DomainEventPublisher $publisher,
    ) {}

    public function handlePaymentCreated(PaymentCreated $event): void
    {
        $payment = $event->payment;

        $this->publisher->publish('PaymentCreated', [
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency,
            'gateway' => $payment->gateway,
        ]);
    }

    public function handlePaymentSucceeded(PaymentSucceeded $event): void
    {
        $payment = $event->payment;

        $this->publisher->publish('PaymentSucceeded', [
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency,
            'gateway' => $payment->gateway,
            'transaction_id' => $event->transactionId,
            'paid_at' => $payment->paid_at?->toIso8601String(),
        ]);
    }

    public function handlePaymentFailed(PaymentFailed $event): void
    {
        $payment = $event->payment;

        $this->publisher->publish('PaymentFailed', [
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'amount' => (float) $payment->amount,
            'gateway' => $payment->gateway,
            'reason' => $event->reason,
            'error_code' => $event->errorCode,
        ]);
    }

    public function handleRefundCreated(RefundCreated $event): void
    {
        $refund = $event->refund;

        $this->publisher->publish('RefundCreated', [
            'refund_id' => $refund->id,
            'payment_id' => $refund->payment_id,
            'order_id' => $refund->order_id,
            'amount' => (float) $refund->amount,
            'currency' => $refund->currency,
            'reason' => $refund->reason,
            'gateway_refund_id' => $refund->gateway_refund_id,
        ]);
    }
}
