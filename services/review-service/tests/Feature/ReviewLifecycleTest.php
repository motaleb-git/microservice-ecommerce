<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\ReviewCreated;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ReviewLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_submit_review_with_verified_purchase(): void
    {
        Event::fake([ReviewCreated::class]);

        $setup = $this->fakeExternalServices();

        $response = $this->actingAsCustomer($setup['user_id'])
            ->postJson('/api/v1/reviews', [
                'product_id' => $setup['product_id'],
                'rating' => 5,
                'title' => 'Great phone',
                'body' => 'Works as expected.',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.rating', 5)
            ->assertJsonPath('data.status', Review::STATUS_PENDING)
            ->assertJsonPath('data.verified_purchase', true);

        Event::assertDispatched(ReviewCreated::class);
    }

    public function test_product_reviews_only_return_approved(): void
    {
        $productId = (string) Str::uuid();
        $userId = (string) Str::uuid();

        Review::query()->create([
            'id' => (string) Str::uuid(),
            'product_id' => $productId,
            'user_id' => $userId,
            'rating' => 4,
            'title' => 'Pending',
            'status' => Review::STATUS_PENDING,
            'verified_purchase' => false,
        ]);

        $approved = Review::query()->create([
            'id' => (string) Str::uuid(),
            'product_id' => $productId,
            'user_id' => (string) Str::uuid(),
            'rating' => 5,
            'title' => 'Approved',
            'status' => Review::STATUS_APPROVED,
            'verified_purchase' => true,
        ]);

        $this->getJson('/api/v1/reviews/products/'.$productId)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $approved->id);
    }

    public function test_admin_can_moderate_review(): void
    {
        $userId = (string) Str::uuid();
        $adminId = (string) Str::uuid();
        $productId = (string) Str::uuid();

        $review = Review::query()->create([
            'id' => (string) Str::uuid(),
            'product_id' => $productId,
            'user_id' => $userId,
            'rating' => 3,
            'title' => 'Okay',
            'status' => Review::STATUS_PENDING,
            'verified_purchase' => false,
        ]);

        $this->fakeExternalServices(userId: $adminId, productId: $productId, roles: ['admin']);

        $this->actingAsAdmin($adminId)
            ->patchJson('/api/v1/reviews/'.$review->id.'/moderate', [
                'status' => Review::STATUS_APPROVED,
                'note' => 'Looks good',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', Review::STATUS_APPROVED);

        $this->assertDatabaseHas('review_moderation_log', [
            'review_id' => $review->id,
            'to_status' => Review::STATUS_APPROVED,
        ]);
    }

    public function test_user_can_mark_helpful_and_report(): void
    {
        $ownerId = (string) Str::uuid();
        $voterId = (string) Str::uuid();
        $productId = (string) Str::uuid();

        $review = Review::query()->create([
            'id' => (string) Str::uuid(),
            'product_id' => $productId,
            'user_id' => $ownerId,
            'rating' => 5,
            'title' => 'Love it',
            'status' => Review::STATUS_APPROVED,
            'verified_purchase' => true,
            'helpful_count' => 0,
        ]);

        $this->fakeExternalServices(userId: $voterId, productId: $productId);

        $this->actingAsCustomer($voterId)
            ->postJson('/api/v1/reviews/'.$review->id.'/helpful')
            ->assertOk()
            ->assertJsonPath('data.helpful_count', 1);

        $this->actingAsCustomer($voterId)
            ->postJson('/api/v1/reviews/'.$review->id.'/report', [
                'reason' => 'Spam content',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('review_reports', [
            'review_id' => $review->id,
            'user_id' => $voterId,
        ]);
    }

    public function test_internal_summary_and_verify_purchase(): void
    {
        $productId = (string) Str::uuid();

        Review::query()->create([
            'id' => (string) Str::uuid(),
            'product_id' => $productId,
            'user_id' => (string) Str::uuid(),
            'rating' => 4,
            'status' => Review::STATUS_APPROVED,
            'verified_purchase' => true,
        ]);

        Review::query()->create([
            'id' => (string) Str::uuid(),
            'product_id' => $productId,
            'user_id' => (string) Str::uuid(),
            'rating' => 5,
            'status' => Review::STATUS_APPROVED,
            'verified_purchase' => false,
        ]);

        $this->getJson('/internal/v1/reviews/products/'.$productId.'/summary')
            ->assertOk()
            ->assertJsonPath('data.total_reviews', 2)
            ->assertJsonPath('data.average_rating', 4.5);

        $setup = $this->fakeExternalServices(productId: $productId, verifiedPurchase: true);

        $this->postJson('/internal/v1/reviews/verify-purchase', [
            'user_id' => $setup['user_id'],
            'product_id' => $productId,
        ])
            ->assertOk()
            ->assertJsonPath('data.verified', true);
    }

    public function test_duplicate_review_is_rejected(): void
    {
        $setup = $this->fakeExternalServices();

        $this->actingAsCustomer($setup['user_id'])
            ->postJson('/api/v1/reviews', [
                'product_id' => $setup['product_id'],
                'rating' => 4,
            ])
            ->assertCreated();

        $this->actingAsCustomer($setup['user_id'])
            ->postJson('/api/v1/reviews', [
                'product_id' => $setup['product_id'],
                'rating' => 5,
            ])
            ->assertStatus(409);
    }
}
