<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class CartCheckedOut
{
    use Dispatchable;

    public function __construct(
        public readonly string $cartId,
        public readonly string $userId,
        public readonly int $itemCount,
        public readonly float $subtotal,
    ) {}
}
