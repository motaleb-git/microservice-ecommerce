<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class ProductDeleted
{
    use Dispatchable;

    public function __construct(
        public readonly string $productId,
        public readonly string $sku,
    ) {}
}
