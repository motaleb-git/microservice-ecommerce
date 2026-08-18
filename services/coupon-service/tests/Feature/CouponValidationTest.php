<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\CouponApplied;
use App\Models\Coupon;
use App\Models\CouponUsage;
use Database\Seeders\CouponSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CouponValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CouponSeeder::class);
    }

    public function test_validates_fixed_coupon_compatible_with_cart_client(): void
    {
        $this->postJson('/internal/v1/coupons/validate', [
            'code' => 'SAVE50',
            'subtotal' => 200,
        ])
            ->assertOk()
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.discount_amount', 50)
            ->assertJsonPath('data.code', 'SAVE50');
    }

    public function test_rejects_coupon_below_minimum_order_amount(): void
    {
        $this->postJson('/api/v1/coupons/validate', [
            'code' => 'SAVE50',
            'subtotal' => 20,
        ])
            ->assertOk()
            ->assertJsonPath('data.valid', false)
            ->assertJsonPath('data.discount_amount', 0);
    }

    public function test_percentage_coupon_respects_max_cap(): void
    {
        $this->postJson('/internal/v1/coupons/validate', [
            'code' => 'PERCENT10',
            'subtotal' => 2000,
        ])
            ->assertOk()
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.discount_amount', 100);
    }

    public function test_free_shipping_coupon_uses_shipping_cost(): void
    {
        $this->postJson('/internal/v1/coupons/validate', [
            'code' => 'FREESHIP',
            'subtotal' => 80,
            'shipping_cost' => 12.5,
        ])
            ->assertOk()
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.discount_amount', 12.5);
    }

    public function test_apply_and_release_coupon_usage(): void
    {
        Event::fake([CouponApplied::class]);

        $coupon = Coupon::query()->where('code', 'SAVE50')->firstOrFail();
        $orderId = (string) Str::uuid();
        $userId = (string) Str::uuid();

        $this->postJson('/internal/v1/coupons/'.$coupon->id.'/apply', [
            'order_id' => $orderId,
            'user_id' => $userId,
            'subtotal' => 200,
        ])
            ->assertCreated()
            ->assertJsonPath('data.discount_amount', 50);

        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id,
            'order_id' => $orderId,
            'status' => CouponUsage::STATUS_APPLIED,
        ]);

        Event::assertDispatched(CouponApplied::class);

        $this->postJson('/internal/v1/coupons/'.$coupon->id.'/release', [
            'order_id' => $orderId,
        ])->assertOk();

        $this->assertDatabaseHas('coupon_usages', [
            'order_id' => $orderId,
            'status' => CouponUsage::STATUS_RELEASED,
        ]);

        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_admin_can_create_and_delete_coupon(): void
    {
        $create = $this->actingAsAdmin()
            ->postJson('/api/v1/coupons', [
                'code' => 'NEW20',
                'name' => 'New Twenty',
                'type' => 'fixed',
                'value' => 20,
            ])
            ->assertCreated();

        $id = $create->json('data.id');

        $this->actingAsAdmin()
            ->getJson('/api/v1/coupons/NEW20')
            ->assertOk()
            ->assertJsonPath('data.code', 'NEW20');

        $this->actingAsAdmin()
            ->deleteJson('/api/v1/coupons/'.$id)
            ->assertOk();

        $this->assertDatabaseMissing('coupons', ['id' => $id]);
    }

    public function test_customer_cannot_manage_coupons(): void
    {
        $this->actingAsCustomer()
            ->postJson('/api/v1/coupons', [
                'code' => 'HACK',
                'name' => 'Hack',
                'type' => 'fixed',
                'value' => 1,
            ])
            ->assertForbidden();
    }

    public function test_admin_can_list_coupons(): void
    {
        $this->actingAsAdmin()
            ->getJson('/api/v1/coupons')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['code' => 'SAVE50'])
            ->assertJsonFragment(['code' => 'FREESHIP']);
    }

    public function test_customer_cannot_list_coupons(): void
    {
        $this->actingAsCustomer()
            ->getJson('/api/v1/coupons')
            ->assertForbidden();
    }
}
