<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\PaymentCreated;
use App\Events\PaymentSucceeded;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

final class CreatePaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_payment(): void
    {
        Event::fake([PaymentCreated::class]);

        $setup = $this->fakeExternalServices();

        $response = $this->actingAsCustomer($setup['user_id'])
            ->withHeader('Idempotency-Key', 'pay-create-1')
            ->postJson('/api/v1/payments', [
                'order_id' => $setup['order_id'],
                'gateway' => Payment::GATEWAY_STRIPE,
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', Payment::STATUS_PROCESSING)
            ->assertJsonPath('data.gateway', Payment::GATEWAY_STRIPE)
            ->assertJsonPath('data.order_id', $setup['order_id']);

        $this->assertNotEmpty($response->json('data.checkout_url'));
        $this->assertDatabaseHas('payments', [
            'order_id' => $setup['order_id'],
            'idempotency_key' => 'pay-create-1',
            'status' => Payment::STATUS_PROCESSING,
        ]);

        Event::assertDispatched(PaymentCreated::class);
    }

    public function test_payment_creation_requires_idempotency_key(): void
    {
        $setup = $this->fakeExternalServices();

        $this->actingAsCustomer($setup['user_id'])
            ->postJson('/api/v1/payments', [
                'order_id' => $setup['order_id'],
                'gateway' => Payment::GATEWAY_COD,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Idempotency-Key header is required.');
    }

    public function test_payment_creation_is_idempotent(): void
    {
        $setup = $this->fakeExternalServices();

        $first = $this->actingAsCustomer($setup['user_id'])
            ->withHeader('Idempotency-Key', 'pay-idempotent')
            ->postJson('/api/v1/payments', [
                'order_id' => $setup['order_id'],
                'gateway' => Payment::GATEWAY_PAYPAL,
            ])
            ->assertCreated();

        $second = $this->actingAsCustomer($setup['user_id'])
            ->withHeader('Idempotency-Key', 'pay-idempotent')
            ->postJson('/api/v1/payments', [
                'order_id' => $setup['order_id'],
                'gateway' => Payment::GATEWAY_PAYPAL,
            ])
            ->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_cod_payment_can_be_created_and_verified(): void
    {
        Event::fake([PaymentCreated::class, PaymentSucceeded::class]);

        $setup = $this->fakeExternalServices();

        $create = $this->actingAsCustomer($setup['user_id'])
            ->withHeader('Idempotency-Key', 'pay-cod-1')
            ->postJson('/api/v1/payments', [
                'order_id' => $setup['order_id'],
                'gateway' => Payment::GATEWAY_COD,
            ])
            ->assertCreated();

        $paymentId = $create->json('data.id');

        $this->actingAsCustomer($setup['user_id'])
            ->postJson('/api/v1/payments/'.$paymentId.'/verify')
            ->assertOk()
            ->assertJsonPath('data.status', Payment::STATUS_SUCCEEDED);

        Event::assertDispatched(PaymentSucceeded::class);
    }
}
