<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Cart;
use Illuminate\Support\Facades\Cache;

final class GuestCartStore
{
    private function cacheKey(string $guestToken): string
    {
        return 'guest_cart:'.$guestToken;
    }

    public function remember(string $guestToken, string $cartId): void
    {
        Cache::put(
            $this->cacheKey($guestToken),
            $cartId,
            now()->addSeconds((int) config('cart.guest_ttl_seconds', 604800)),
        );
    }

    public function forget(string $guestToken): void
    {
        Cache::forget($this->cacheKey($guestToken));
    }
}
