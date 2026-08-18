<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\RefundCreated;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PaymentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_payment_and_history(): void
    {
        $userId = (string) Str::uuid();
        $payment = $this->createPayment($userId);
        $this->fakeExternalServices(userId: $userId);

        $this->actingAsCustomer($userId)
            ->getJson('/api/v1/payments/'.$payment->id)
            ->assertOk()
            ->assertJsonPath('data.id', $payment->id);

        $this->actingAsCustomer($userId)
            ->getJson('/api/v1/payments/history')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_webhook_with_valid_signature_marks_payment_succeeded(): void
    {
        $userId = (string) Str::uuid();
        $payment = $this->createPayment($userId, Payment::STATUS_PROCESSING, Payment::GATEWAY_STRIPE);
        $this->fakeExternalServices(userId: $userId, orderId: $payment->order_id);

        $payload = [
            'id' => 'evt_123',
            'type' => 'payment_intent.succeeded',
            'gateway_payment_id' => $payment->gateway_payment_id,
            'status' => 'succeeded',
            'transaction_id' => 'txn_webhook_1',
        ];

        $this->withHeader('X-Webhook-Signature', 'local-webhook-secret')
            ->postJson('/webhooks/stripe', $payload)
            ->assertOk()
            ->assertJsonPath('data.signature_valid', true)
            ->assertJsonPath('data.processing_status', 'processed');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_SUCCEEDED,
        ]);
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        $this->withHeader('X-Webhook-Signature', 'wrong-secret')
            ->postJson('/webhooks/stripe', [
                'gateway_payment_id' => 'STRIPE_ABC',
                'status' => 'succeeded',
            ])
            ->assertStatus(401)
            ->assertJsonPath('data.signature_valid', false);
    }

    public function test_internal_refund_processes_successful_payment(): void
    {
        Event::fake([RefundCreated::class]);

        $userId = (string) Str::uuid();
        $payment = $this->createPayment($userId, Payment::STATUS_SUCCEEDED, Payment::GATEWAY_STRIPE);
        $this->fakeExternalServices(userId: $userId, orderId: $payment->order_id);

        $this->withHeader('Idempotency-Key', 'refund-1')
            ->postJson('/internal/v1/payments/refund', [
                'payment_id' => $payment->id,
                'reason' => 'customer_request',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', Refund::STATUS_SUCCEEDED);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_REFUNDED,
        ]);

        Event::assertDispatched(RefundCreated::class);
    }

    public function test_internal_create_payment_endpoint(): void
    {
        $setup = $this->fakeExternalServices();

        $this->withHeader('Idempotency-Key', 'internal-pay-1')
            ->postJson('/internal/v1/payments/create', [
                'order_id' => $setup['order_id'],
                'gateway' => Payment::GATEWAY_SSLCOMMERZ,
                'user_id' => $setup['user_id'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.gateway', Payment::GATEWAY_SSLCOMMERZ);
    }

    private function createPayment(
        string $userId,
        string $status = Payment::STATUS_PROCESSING,
        string $gateway = Payment::GATEWAY_STRIPE,
    ): Payment {
        $payment = Payment::query()->create([
            'id' => (string) Str::uuid(),
            'order_id' => (string) Str::uuid(),
            'user_id' => $userId,
            'gateway' => $gateway,
            'status' => $status,
            'amount' => 1521.98,
            'currency' => 'USD',
            'gateway_payment_id' => strtoupper($gateway).'_TEST123',
            'checkout_url' => 'https://checkout.local/pay/'.$gateway.'/TEST123',
            'paid_at' => $status === Payment::STATUS_SUCCEEDED ? now() : null,
        ]);

        Transaction::query()->create([
            'payment_id' => $payment->id,
            'type' => Transaction::TYPE_CHARGE,
            'status' => $status === Payment::STATUS_SUCCEEDED
                ? Transaction::STATUS_SUCCEEDED
                : Transaction::STATUS_PENDING,
            'amount' => $payment->amount,
            'gateway_transaction_id' => 'TXN_SEED',
        ]);

        return $payment;
    }
}
