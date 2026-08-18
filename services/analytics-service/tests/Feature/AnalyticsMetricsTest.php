<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ProcessedEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AnalyticsMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_pipeline_updates_dashboard_metrics(): void
    {
        $userId = (string) Str::uuid();
        $productId = (string) Str::uuid();
        $categoryId = (string) Str::uuid();
        $orderId = (string) Str::uuid();

        $this->postJson('/internal/v1/events/consume', [
            'event' => 'UserRegistered',
            'event_id' => (string) Str::uuid(),
            'occurred_at' => now()->toIso8601String(),
            'data' => ['user_id' => $userId],
        ])->assertStatus(202);

        $this->postJson('/internal/v1/events/consume', [
            'event' => 'ProductCreated',
            'event_id' => (string) Str::uuid(),
            'data' => [
                'product_id' => $productId,
                'name' => 'Acme Phone X',
                'sku' => 'ACME-PHONE-X',
                'category_id' => $categoryId,
                'price' => 699.99,
                'status' => 'active',
            ],
        ])->assertStatus(202);

        $this->postJson('/internal/v1/events/consume', [
            'event' => 'OrderCreated',
            'event_id' => (string) Str::uuid(),
            'occurred_at' => now()->toIso8601String(),
            'data' => [
                'order_id' => $orderId,
                'user_id' => $userId,
                'total' => 699.99,
                'items' => [[
                    'product_id' => $productId,
                    'category_id' => $categoryId,
                    'sku' => 'ACME-PHONE-X',
                    'name' => 'Acme Phone X',
                    'quantity' => 1,
                    'unit_price' => 699.99,
                    'line_total' => 699.99,
                ]],
            ],
        ])->assertStatus(202);

        $this->postJson('/internal/v1/events/consume', [
            'event' => 'PaymentSucceeded',
            'event_id' => (string) Str::uuid(),
            'occurred_at' => now()->toIso8601String(),
            'data' => [
                'order_id' => $orderId,
                'amount' => 699.99,
                'currency' => 'USD',
            ],
        ])->assertStatus(202);

        $this->actingAsAdmin()
            ->getJson('/api/v1/analytics/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_customers', 1)
            ->assertJsonPath('data.total_products', 1)
            ->assertJsonPath('data.total_orders', 1)
            ->assertJsonPath('data.paid_orders', 1)
            ->assertJsonPath('data.total_revenue', 699.99)
            ->assertJsonPath('data.average_order_value', 699.99);

        $this->actingAsAdmin()
            ->getJson('/api/v1/analytics/products/top')
            ->assertOk()
            ->assertJsonPath('data.0.product_id', $productId)
            ->assertJsonPath('data.0.revenue', 699.99);

        $this->actingAsAdmin()
            ->getJson('/api/v1/analytics/categories/top')
            ->assertOk()
            ->assertJsonPath('data.0.category_id', $categoryId);

        $this->actingAsAdmin()
            ->getJson('/api/v1/analytics/sales/daily')
            ->assertOk()
            ->assertJsonPath('data.0.paid_order_count', 1);
    }

    public function test_event_consumption_is_idempotent(): void
    {
        $eventId = (string) Str::uuid();

        $payload = [
            'event' => 'UserRegistered',
            'event_id' => $eventId,
            'data' => ['user_id' => (string) Str::uuid()],
        ];

        $this->postJson('/internal/v1/events/consume', $payload)
            ->assertStatus(202)
            ->assertJsonPath('data.action', 'customer_incremented');

        $this->postJson('/internal/v1/events/consume', $payload)
            ->assertStatus(202)
            ->assertJsonPath('data.action', 'duplicate');

        $this->assertSame(1, ProcessedEvent::query()->where('event_id', $eventId)->count());
    }

    public function test_refund_and_cancel_adjust_metrics(): void
    {
        $this->postJson('/internal/v1/events/consume', [
            'event' => 'OrderCreated',
            'event_id' => (string) Str::uuid(),
            'data' => [
                'order_id' => (string) Str::uuid(),
                'user_id' => (string) Str::uuid(),
                'items' => [],
            ],
        ])->assertStatus(202);

        $this->postJson('/internal/v1/events/consume', [
            'event' => 'PaymentSucceeded',
            'event_id' => (string) Str::uuid(),
            'data' => ['amount' => 100],
        ])->assertStatus(202);

        $this->postJson('/internal/v1/events/consume', [
            'event' => 'RefundCreated',
            'event_id' => (string) Str::uuid(),
            'data' => ['amount' => 25, 'payment_id' => (string) Str::uuid()],
        ])->assertStatus(202);

        $this->postJson('/internal/v1/events/consume', [
            'event' => 'OrderCancelled',
            'event_id' => (string) Str::uuid(),
            'data' => ['order_id' => (string) Str::uuid()],
        ])->assertStatus(202);

        $this->actingAsAdmin()
            ->getJson('/api/v1/analytics/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_revenue', 100)
            ->assertJsonPath('data.net_revenue', 75)
            ->assertJsonPath('data.refunds.count', 1)
            ->assertJsonPath('data.cancelled_orders', 1);
    }

    public function test_customer_cannot_access_analytics(): void
    {
        $this->actingAsCustomer()
            ->getJson('/api/v1/analytics/dashboard')
            ->assertForbidden();
    }

    public function test_review_and_coupon_events_are_tracked(): void
    {
        $productId = (string) Str::uuid();

        $this->postJson('/internal/v1/events/consume', [
            'event' => 'ReviewCreated',
            'event_id' => (string) Str::uuid(),
            'data' => [
                'review_id' => (string) Str::uuid(),
                'product_id' => $productId,
                'user_id' => (string) Str::uuid(),
                'rating' => 5,
            ],
        ])->assertStatus(202);

        $this->postJson('/internal/v1/events/consume', [
            'event' => 'CouponApplied',
            'event_id' => (string) Str::uuid(),
            'data' => [
                'coupon_id' => (string) Str::uuid(),
                'coupon_code' => 'SAVE50',
                'order_id' => (string) Str::uuid(),
                'discount_amount' => 50,
            ],
        ])->assertStatus(202);

        $this->actingAsAdmin()
            ->getJson('/api/v1/analytics/dashboard')
            ->assertOk()
            ->assertJsonPath('data.reviews_created', 1)
            ->assertJsonPath('data.coupons_applied', 1);

        $this->actingAsAdmin()
            ->getJson('/api/v1/analytics/products/top')
            ->assertOk()
            ->assertJsonPath('data.0.average_rating', 5);
    }
}
