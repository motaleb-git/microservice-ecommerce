<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class StockDeducted
{
    use Dispatchable;

    /**
     * @param  list<array{sku: string, quantity: int, warehouse_id: string}>  $items
     */
    public function __construct(
        public readonly string $orderId,
        public readonly ?string $reservationId,
        public readonly array $items,
    ) {}
}
