<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\CouponApplied;
use App\Messaging\DomainEventPublisher;

final class LogCouponEventPayload
{
    public function __construct(
        private readonly DomainEventPublisher $publisher,
    ) {}

    public function handleCouponApplied(CouponApplied $event): void
    {
        $this->publisher->publish('CouponApplied', [
            'coupon_id' => $event->coupon->id,
            'coupon_code' => $event->coupon->code,
            'order_id' => $event->usage->order_id,
            'user_id' => $event->usage->user_id,
            'discount_type' => $event->coupon->type,
            'discount_amount' => (float) $event->usage->discount_amount,
        ]);
    }
}
