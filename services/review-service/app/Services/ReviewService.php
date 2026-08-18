<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\ReviewCreated;
use App\Models\Review;
use App\Models\ReviewHelpfulVote;
use App\Models\ReviewImage;
use App\Models\ReviewModerationLog;
use App\Models\ReviewReport;
use App\Services\Clients\CatalogClient;
use App\Services\Clients\OrderClient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ReviewService
{
    public function __construct(
        private readonly CatalogClient $catalogClient,
        private readonly OrderClient $orderClient,
    ) {}

    public function listForProduct(string $productId, int $perPage = 20): LengthAwarePaginator
    {
        return Review::query()
            ->with('images')
            ->where('product_id', $productId)
            ->where('status', Review::STATUS_APPROVED)
            ->latest()
            ->paginate(min(max($perPage, 1), 100));
    }

    public function listAll(int $perPage = 20, ?string $status = null): LengthAwarePaginator
    {
        $query = Review::query()->with('images')->latest();

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query->paginate(min(max($perPage, 1), 100));
    }

    /**
     * @param  array{
     *     product_id: string,
     *     rating: int,
     *     title?: string|null,
     *     body?: string|null,
     *     image_urls?: list<string>|null,
     *     order_id?: string|null
     * }  $payload
     */
    public function create(string $userId, array $payload): Review
    {
        return DB::transaction(function () use ($userId, $payload): Review {
            $this->catalogClient->assertProductExists($payload['product_id']);

            if (Review::query()->where('product_id', $payload['product_id'])->where('user_id', $userId)->exists()) {
                throw new ConflictHttpException('You have already reviewed this product.');
            }

            $purchase = $this->orderClient->findVerifiedPurchase($userId, $payload['product_id']);
            $verified = $purchase['verified'];
            $orderId = $payload['order_id'] ?? $purchase['order_id'];

            $autoApprove = (bool) config('reviews.auto_approve', false);

            $review = Review::query()->create([
                'id' => (string) Str::uuid(),
                'product_id' => $payload['product_id'],
                'user_id' => $userId,
                'rating' => (int) $payload['rating'],
                'title' => $payload['title'] ?? null,
                'body' => $payload['body'] ?? null,
                'status' => $autoApprove ? Review::STATUS_APPROVED : Review::STATUS_PENDING,
                'verified_purchase' => $verified,
                'order_id' => $orderId,
            ]);

            foreach (array_values($payload['image_urls'] ?? []) as $index => $url) {
                ReviewImage::query()->create([
                    'id' => (string) Str::uuid(),
                    'review_id' => $review->id,
                    'url' => $url,
                    'sort_order' => $index,
                ]);
            }

            $review = $review->load('images');

            ReviewCreated::dispatch($review);

            return $review;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(string $userId, string $reviewId, array $payload): Review
    {
        return DB::transaction(function () use ($userId, $reviewId, $payload): Review {
            $review = Review::query()->where('user_id', $userId)->findOrFail($reviewId);

            $review->update(array_filter([
                'rating' => $payload['rating'] ?? null,
                'title' => array_key_exists('title', $payload) ? $payload['title'] : null,
                'body' => array_key_exists('body', $payload) ? $payload['body'] : null,
                'status' => config('reviews.auto_approve') ? Review::STATUS_APPROVED : Review::STATUS_PENDING,
            ], fn ($value) => $value !== null));

            if (array_key_exists('image_urls', $payload)) {
                $review->images()->delete();
                foreach (array_values($payload['image_urls'] ?? []) as $index => $url) {
                    ReviewImage::query()->create([
                        'id' => (string) Str::uuid(),
                        'review_id' => $review->id,
                        'url' => $url,
                        'sort_order' => $index,
                    ]);
                }
            }

            return $review->fresh('images');
        });
    }

    public function delete(string $userId, string $reviewId): void
    {
        $review = Review::query()->where('user_id', $userId)->findOrFail($reviewId);
        $review->images()->delete();
        $review->helpfulVotes()->delete();
        $review->reports()->delete();
        $review->moderationLogs()->delete();
        $review->delete();
    }

    public function markHelpful(string $userId, string $reviewId): Review
    {
        return DB::transaction(function () use ($userId, $reviewId): Review {
            $review = Review::query()->lockForUpdate()->findOrFail($reviewId);

            if ($review->status !== Review::STATUS_APPROVED) {
                throw new UnprocessableEntityHttpException('Only approved reviews can be marked helpful.');
            }

            $exists = ReviewHelpfulVote::query()
                ->where('review_id', $reviewId)
                ->where('user_id', $userId)
                ->exists();

            if ($exists) {
                return $review->load('images');
            }

            ReviewHelpfulVote::query()->create([
                'id' => (string) Str::uuid(),
                'review_id' => $reviewId,
                'user_id' => $userId,
            ]);

            $review->increment('helpful_count');

            return $review->fresh('images');
        });
    }

    public function report(string $userId, string $reviewId, string $reason): ReviewReport
    {
        $review = Review::query()->findOrFail($reviewId);

        $existing = ReviewReport::query()
            ->where('review_id', $review->id)
            ->where('user_id', $userId)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return ReviewReport::query()->create([
            'id' => (string) Str::uuid(),
            'review_id' => $review->id,
            'user_id' => $userId,
            'reason' => $reason,
            'status' => ReviewReport::STATUS_OPEN,
        ]);
    }

    public function moderate(string $moderatorId, string $reviewId, string $status, ?string $note = null): Review
    {
        return DB::transaction(function () use ($moderatorId, $reviewId, $status, $note): Review {
            $review = Review::query()->lockForUpdate()->findOrFail($reviewId);
            $from = $review->status;

            $review->update(['status' => $status]);

            ReviewModerationLog::query()->create([
                'id' => (string) Str::uuid(),
                'review_id' => $review->id,
                'moderator_id' => $moderatorId,
                'from_status' => $from,
                'to_status' => $status,
                'note' => $note,
            ]);

            return $review->fresh('images');
        });
    }

    /**
     * @return array{product_id: string, average_rating: float, total_reviews: int, rating_breakdown: array<int, int>}
     */
    public function summary(string $productId): array
    {
        $reviews = Review::query()
            ->where('product_id', $productId)
            ->where('status', Review::STATUS_APPROVED)
            ->get(['rating']);

        $breakdown = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        foreach ($reviews as $review) {
            $breakdown[$review->rating] = ($breakdown[$review->rating] ?? 0) + 1;
        }

        $total = $reviews->count();
        $average = $total > 0 ? round((float) $reviews->avg('rating'), 2) : 0.0;

        return [
            'product_id' => $productId,
            'average_rating' => $average,
            'total_reviews' => $total,
            'rating_breakdown' => $breakdown,
        ];
    }

    /**
     * @return array{verified: bool, order_id: string|null}
     */
    public function verifyPurchase(string $userId, string $productId): array
    {
        return $this->orderClient->findVerifiedPurchase($userId, $productId);
    }
}
