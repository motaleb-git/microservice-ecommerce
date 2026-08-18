<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\OrderDelivered;
use App\Events\OrderShipped;
use App\Events\ShipmentCreated;
use App\Models\Shipment;
use Database\Seeders\ShippingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

final class ShipmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ShippingSeeder::class);
    }

    public function test_internal_create_shipment_is_idempotent(): void
    {
        Event::fake([ShipmentCreated::class]);

        $setup = $this->fakeExternalServices();

        $first = $this->withHeader('Idempotency-Key', 'ship-1')
            ->postJson('/internal/v1/shipments/create', [
                'order_id' => $setup['order_id'],
                'method_code' => 'express',
            ])
            ->assertCreated();

        $second = $this->withHeader('Idempotency-Key', 'ship-1')
            ->postJson('/internal/v1/shipments/create', [
                'order_id' => $setup['order_id'],
                'method_code' => 'express',
            ])
            ->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Shipment::query()->count());
        Event::assertDispatched(ShipmentCreated::class);
    }

    public function test_shipment_status_lifecycle_to_delivered(): void
    {
        Event::fake([OrderShipped::class, OrderDelivered::class]);

        $setup = $this->fakeExternalServices();

        $create = $this->postJson('/internal/v1/shipments/create', [
            'order_id' => $setup['order_id'],
            'method_code' => 'standard',
        ])->assertCreated();

        $shipmentId = $create->json('data.id');

        $this->patchJson('/internal/v1/shipments/'.$shipmentId.'/status', [
            'status' => Shipment::STATUS_PROCESSING,
        ])->assertOk()->assertJsonPath('data.status', Shipment::STATUS_PROCESSING);

        $this->patchJson('/internal/v1/shipments/'.$shipmentId.'/status', [
            'status' => Shipment::STATUS_SHIPPED,
            'tracking_number' => 'ACM123456789',
            'location' => 'Origin warehouse',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', Shipment::STATUS_SHIPPED)
            ->assertJsonPath('data.tracking_number', 'ACM123456789');

        $this->patchJson('/internal/v1/shipments/'.$shipmentId.'/status', [
            'status' => Shipment::STATUS_IN_TRANSIT,
            'location' => 'Regional hub',
        ])->assertOk();

        $this->patchJson('/internal/v1/shipments/'.$shipmentId.'/status', [
            'status' => Shipment::STATUS_OUT_FOR_DELIVERY,
        ])->assertOk();

        $this->patchJson('/internal/v1/shipments/'.$shipmentId.'/status', [
            'status' => Shipment::STATUS_DELIVERED,
            'location' => 'Customer address',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', Shipment::STATUS_DELIVERED);

        Event::assertDispatched(OrderShipped::class);
        Event::assertDispatched(OrderDelivered::class);

        $this->assertDatabaseCount('tracking_events', 6);
    }

    public function test_authenticated_user_can_view_shipment_and_tracking(): void
    {
        $setup = $this->fakeExternalServices();

        $shipmentId = $this->postJson('/internal/v1/shipments/create', [
            'order_id' => $setup['order_id'],
            'method_code' => 'overnight',
        ])->assertCreated()->json('data.id');

        $this->actingAsCustomer($setup['user_id'])
            ->getJson('/api/v1/shipping/shipments/'.$shipmentId)
            ->assertOk()
            ->assertJsonPath('data.id', $shipmentId);

        $this->actingAsCustomer($setup['user_id'])
            ->getJson('/api/v1/shipping/shipments/'.$shipmentId.'/tracking')
            ->assertOk()
            ->assertJsonPath('data.shipment_id', $shipmentId)
            ->assertJsonCount(1, 'data.events');
    }

    public function test_rejects_shipment_when_order_not_paid(): void
    {
        $setup = $this->fakeExternalServices(orderStatus: 'PAYMENT_PENDING');

        $this->postJson('/internal/v1/shipments/create', [
            'order_id' => $setup['order_id'],
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Order is not ready for shipment.');
    }
}
