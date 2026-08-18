<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Shipment;
use Illuminate\Foundation\Events\Dispatchable;

final class OrderDelivered
{
    use Dispatchable;

    public function __construct(
        public readonly Shipment $shipment,
        public readonly ?string $orderNumber = null,
    ) {}
}
