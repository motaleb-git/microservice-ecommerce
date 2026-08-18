<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\StockReservation;
use Illuminate\Foundation\Events\Dispatchable;

final class StockReserved
{
    use Dispatchable;

    public function __construct(
        public readonly StockReservation $reservation,
    ) {}
}
