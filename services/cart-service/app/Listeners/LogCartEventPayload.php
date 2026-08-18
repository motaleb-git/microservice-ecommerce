<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\CartCheckedOut;
use App\Messaging\DomainEventPublisher;

final class LogCartEventPayload
{
    public function __construct(
        private readonly DomainEventPublisher $publisher,
    ) {}

    public function handleCartCheckedOut(CartCheckedOut $event): void
    {
        $this->publisher->publish('CartCheckedOut', [
            'cart_id' => $event->cartId,
            'user_id' => $event->userId,
            'item_count' => $event->itemCount,
            'subtotal' => $event->subtotal,
        ]);
    }
}
