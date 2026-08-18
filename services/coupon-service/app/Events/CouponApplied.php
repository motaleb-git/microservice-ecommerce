<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Coupon;
use App\Models\CouponUsage;
use Illuminate\Foundation\Events\Dispatchable;

final class CouponApplied
{
    use Dispatchable;

    public function __construct(
        public readonly Coupon $coupon,
        public readonly CouponUsage $usage,
    ) {}
}
