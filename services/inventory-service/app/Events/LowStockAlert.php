<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class LowStockAlert
{
    use Dispatchable;

    public function __construct(
        public readonly string $sku,
        public readonly string $warehouseId,
        public readonly int $currentQuantity,
        public readonly int $threshold,
        public readonly ?string $productId = null,
    ) {}
}
