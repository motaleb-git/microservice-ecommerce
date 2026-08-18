<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ProductCreated;
use App\Events\ProductDeleted;
use App\Events\ProductUpdated;
use App\Messaging\DomainEventPublisher;

final class LogCatalogEventPayload
{
    public function __construct(
        private readonly DomainEventPublisher $publisher,
    ) {}

    public function handleProductCreated(ProductCreated $event): void
    {
        $this->publisher->publish('ProductCreated', [
            'product_id' => $event->product->id,
            'name' => $event->product->name,
            'sku' => $event->product->sku,
            'price' => (float) $event->product->price,
            'category_id' => $event->product->category_id,
            'brand_id' => $event->product->brand_id,
            'status' => $event->product->status,
        ]);
    }

    public function handleProductUpdated(ProductUpdated $event): void
    {
        $this->publisher->publish('ProductUpdated', [
            'product_id' => $event->product->id,
            'name' => $event->product->name,
            'sku' => $event->product->sku,
            'price' => (float) $event->product->price,
            'category_id' => $event->product->category_id,
            'brand_id' => $event->product->brand_id,
            'status' => $event->product->status,
            'changed_fields' => $event->changedFields,
        ]);
    }

    public function handleProductDeleted(ProductDeleted $event): void
    {
        $this->publisher->publish('ProductDeleted', [
            'product_id' => $event->productId,
            'sku' => $event->sku,
        ]);
    }
}
