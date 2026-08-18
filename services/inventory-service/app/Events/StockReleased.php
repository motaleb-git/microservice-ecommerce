<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class StockReleased
{
    use Dispatchable;

    public function __construct(
        public readonly string $reservationId,
        public readonly string $orderId,
        public readonly string $reason,
    ) {}
}
