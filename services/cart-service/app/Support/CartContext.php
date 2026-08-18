<?php

declare(strict_types=1);

namespace App\Support;

final class CartContext
{
    public function __construct(
        public readonly ?string $authUserId = null,
        public readonly ?string $guestToken = null,
    ) {}

    public function isAuthenticated(): bool
    {
        return $this->authUserId !== null;
    }
}
