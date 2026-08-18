<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Refund;
use Illuminate\Foundation\Events\Dispatchable;

final class RefundCreated
{
    use Dispatchable;

    public function __construct(
        public readonly Refund $refund,
    ) {}
}
