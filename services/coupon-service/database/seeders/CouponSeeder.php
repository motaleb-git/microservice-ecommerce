<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::query()->create([
            'id' => (string) Str::uuid(),
            'code' => 'SAVE50',
            'name' => 'Save $50',
            'type' => Coupon::TYPE_FIXED,
            'value' => 50.00,
            'min_order_amount' => 100.00,
            'usage_limit' => 1000,
            'usage_limit_per_user' => 3,
            'is_active' => true,
        ]);

        Coupon::query()->create([
            'id' => (string) Str::uuid(),
            'code' => 'PERCENT10',
            'name' => '10% Off',
            'type' => Coupon::TYPE_PERCENTAGE,
            'value' => 10.00,
            'max_discount_amount' => 100.00,
            'is_active' => true,
        ]);

        Coupon::query()->create([
            'id' => (string) Str::uuid(),
            'code' => 'FREESHIP',
            'name' => 'Free Shipping',
            'type' => Coupon::TYPE_FREE_SHIPPING,
            'value' => 0,
            'min_order_amount' => 50.00,
            'is_active' => true,
        ]);
    }
}
