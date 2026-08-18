<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReviewCreated;
use App\Messaging\DomainEventPublisher;

final class LogReviewEventPayload
{
    public function __construct(
        private readonly DomainEventPublisher $publisher,
    ) {}

    public function handleReviewCreated(ReviewCreated $event): void
    {
        $review = $event->review;

        $this->publisher->publish('ReviewCreated', [
            'review_id' => $review->id,
            'product_id' => $review->product_id,
            'user_id' => $review->user_id,
            'rating' => $review->rating,
            'title' => $review->title,
            'verified_purchase' => $review->verified_purchase,
        ]);
    }
}
