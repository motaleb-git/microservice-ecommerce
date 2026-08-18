<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\CouponApplied;
use App\Models\Coupon;
use App\Models\CouponRule;
use App\Models\CouponUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class CouponService
{
    /**
     * @param  array{
     *     code: string,
     *     subtotal: float,
     *     shipping_cost?: float|null,
     *     user_id?: string|null,
     *     product_ids?: list<string>|null,
     *     category_ids?: list<string>|null
     * }  $payload
     * @return array{valid: bool, discount_amount: float, code: string, coupon_id: string, type: string, message: string}
     */
    public function validate(array $payload): array
    {
        $coupon = Coupon::query()
            ->with('rules')
            ->whereRaw('UPPER(code) = ?', [strtoupper($payload['code'])])
            ->first();

        if ($coupon === null) {
            return $this->invalidResult($payload['code'], 'Coupon not found.');
        }

        $reason = $this->eligibilityFailure($coupon, $payload);
        if ($reason !== null) {
            return $this->invalidResult($coupon->code, $reason, $coupon);
        }

        $discount = $this->calculateDiscount(
            $coupon,
            (float) $payload['subtotal'],
            (float) ($payload['shipping_cost'] ?? 0),
        );

        return [
            'valid' => true,
            'discount_amount' => $discount,
            'code' => $coupon->code,
            'coupon_id' => $coupon->id,
            'type' => $coupon->type,
            'message' => 'Coupon is valid.',
        ];
    }

    /**
     * @param  array{
     *     code?: string|null,
     *     user_id?: string|null,
     *     order_id: string,
     *     subtotal: float,
     *     shipping_cost?: float|null,
     *     product_ids?: list<string>|null,
     *     category_ids?: list<string>|null
     * }  $payload
     */
    public function apply(string $couponId, array $payload): CouponUsage
    {
        return DB::transaction(function () use ($couponId, $payload): CouponUsage {
            $coupon = Coupon::query()->lockForUpdate()->with('rules')->findOrFail($couponId);

            if (isset($payload['code']) && strtoupper((string) $payload['code']) !== strtoupper($coupon->code)) {
                throw new UnprocessableEntityHttpException('Coupon code mismatch.');
            }

            $reason = $this->eligibilityFailure($coupon, [
                'subtotal' => $payload['subtotal'],
                'user_id' => $payload['user_id'] ?? null,
                'product_ids' => $payload['product_ids'] ?? null,
                'category_ids' => $payload['category_ids'] ?? null,
            ]);

            if ($reason !== null) {
                throw new UnprocessableEntityHttpException($reason);
            }

            $existing = CouponUsage::query()
                ->where('coupon_id', $coupon->id)
                ->where('order_id', $payload['order_id'])
                ->where('status', CouponUsage::STATUS_APPLIED)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $discount = $this->calculateDiscount(
                $coupon,
                (float) $payload['subtotal'],
                (float) ($payload['shipping_cost'] ?? 0),
            );

            $usage = CouponUsage::query()->create([
                'id' => (string) Str::uuid(),
                'coupon_id' => $coupon->id,
                'user_id' => $payload['user_id'] ?? null,
                'order_id' => $payload['order_id'],
                'discount_amount' => $discount,
                'status' => CouponUsage::STATUS_APPLIED,
            ]);

            $coupon->increment('used_count');

            CouponApplied::dispatch($coupon->fresh(), $usage);

            return $usage;
        });
    }

    public function release(string $couponId, ?string $orderId = null): void
    {
        DB::transaction(function () use ($couponId, $orderId): void {
            $coupon = Coupon::query()->lockForUpdate()->findOrFail($couponId);

            $query = CouponUsage::query()
                ->where('coupon_id', $couponId)
                ->where('status', CouponUsage::STATUS_APPLIED);

            if ($orderId !== null) {
                $query->where('order_id', $orderId);
            }

            $usages = $query->lockForUpdate()->get();

            if ($usages->isEmpty()) {
                return;
            }

            foreach ($usages as $usage) {
                $usage->update(['status' => CouponUsage::STATUS_RELEASED]);
            }

            $coupon->update([
                'used_count' => max(0, $coupon->used_count - $usages->count()),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload): Coupon
    {
        return DB::transaction(function () use ($payload): Coupon {
            $coupon = Coupon::query()->create([
                'id' => (string) Str::uuid(),
                'code' => strtoupper((string) $payload['code']),
                'name' => $payload['name'],
                'type' => $payload['type'],
                'value' => $payload['value'],
                'min_order_amount' => $payload['min_order_amount'] ?? null,
                'max_discount_amount' => $payload['max_discount_amount'] ?? null,
                'usage_limit' => $payload['usage_limit'] ?? null,
                'usage_limit_per_user' => $payload['usage_limit_per_user'] ?? null,
                'starts_at' => $payload['starts_at'] ?? null,
                'expires_at' => $payload['expires_at'] ?? null,
                'is_active' => $payload['is_active'] ?? true,
            ]);

            $this->syncRules($coupon, $payload['product_ids'] ?? [], $payload['category_ids'] ?? []);

            return $coupon->load('rules');
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(string $id, array $payload): Coupon
    {
        return DB::transaction(function () use ($id, $payload): Coupon {
            $coupon = Coupon::query()->findOrFail($id);

            $coupon->update(array_filter([
                'code' => isset($payload['code']) ? strtoupper((string) $payload['code']) : null,
                'name' => $payload['name'] ?? null,
                'type' => $payload['type'] ?? null,
                'value' => $payload['value'] ?? null,
                'min_order_amount' => array_key_exists('min_order_amount', $payload) ? $payload['min_order_amount'] : null,
                'max_discount_amount' => array_key_exists('max_discount_amount', $payload) ? $payload['max_discount_amount'] : null,
                'usage_limit' => array_key_exists('usage_limit', $payload) ? $payload['usage_limit'] : null,
                'usage_limit_per_user' => array_key_exists('usage_limit_per_user', $payload) ? $payload['usage_limit_per_user'] : null,
                'starts_at' => array_key_exists('starts_at', $payload) ? $payload['starts_at'] : null,
                'expires_at' => array_key_exists('expires_at', $payload) ? $payload['expires_at'] : null,
                'is_active' => array_key_exists('is_active', $payload) ? $payload['is_active'] : null,
            ], fn ($value) => $value !== null));

            if (array_key_exists('product_ids', $payload) || array_key_exists('category_ids', $payload)) {
                $this->syncRules(
                    $coupon,
                    $payload['product_ids'] ?? [],
                    $payload['category_ids'] ?? [],
                );
            }

            return $coupon->fresh('rules');
        });
    }

    public function delete(string $id): void
    {
        $coupon = Coupon::query()->findOrFail($id);
        $coupon->rules()->delete();
        $coupon->delete();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Coupon>
     */
    public function list()
    {
        return Coupon::query()->with('rules')->orderBy('code')->get();
    }

    public function findByCode(string $code): Coupon
    {
        $coupon = Coupon::query()
            ->with('rules')
            ->whereRaw('UPPER(code) = ?', [strtoupper($code)])
            ->first();

        if ($coupon === null) {
            throw new NotFoundHttpException('Coupon not found.');
        }

        return $coupon;
    }

    public function find(string $id): Coupon
    {
        return Coupon::query()->with('rules')->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function eligibilityFailure(Coupon $coupon, array $payload): ?string
    {
        if (! $coupon->is_active) {
            return 'Coupon is inactive.';
        }

        if ($coupon->starts_at !== null && $coupon->starts_at->isFuture()) {
            return 'Coupon is not active yet.';
        }

        if ($coupon->expires_at !== null && $coupon->expires_at->isPast()) {
            return 'Coupon has expired.';
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            return 'Coupon usage limit reached.';
        }

        $subtotal = (float) ($payload['subtotal'] ?? 0);
        if ($coupon->min_order_amount !== null && $subtotal < (float) $coupon->min_order_amount) {
            return 'Order does not meet the minimum amount for this coupon.';
        }

        $userId = $payload['user_id'] ?? null;
        if ($userId && $coupon->usage_limit_per_user !== null) {
            $userUses = CouponUsage::query()
                ->where('coupon_id', $coupon->id)
                ->where('user_id', $userId)
                ->where('status', CouponUsage::STATUS_APPLIED)
                ->count();

            if ($userUses >= $coupon->usage_limit_per_user) {
                return 'Per-user coupon usage limit reached.';
            }
        }

        $productRules = $coupon->rules->where('rule_type', CouponRule::TYPE_PRODUCT);
        if ($productRules->isNotEmpty()) {
            $productIds = collect($payload['product_ids'] ?? [])->map(fn ($id) => (string) $id)->all();
            $allowed = $productRules->pluck('target_id')->map(fn ($id) => (string) $id)->all();
            if ($productIds === [] || count(array_intersect($productIds, $allowed)) === 0) {
                return 'Coupon is not valid for the selected products.';
            }
        }

        $categoryRules = $coupon->rules->where('rule_type', CouponRule::TYPE_CATEGORY);
        if ($categoryRules->isNotEmpty()) {
            $categoryIds = collect($payload['category_ids'] ?? [])->map(fn ($id) => (string) $id)->all();
            $allowed = $categoryRules->pluck('target_id')->map(fn ($id) => (string) $id)->all();
            if ($categoryIds === [] || count(array_intersect($categoryIds, $allowed)) === 0) {
                return 'Coupon is not valid for the selected categories.';
            }
        }

        return null;
    }

    private function calculateDiscount(Coupon $coupon, float $subtotal, float $shippingCost): float
    {
        $discount = match ($coupon->type) {
            Coupon::TYPE_PERCENTAGE => round($subtotal * ((float) $coupon->value / 100), 2),
            Coupon::TYPE_FIXED => round((float) $coupon->value, 2),
            Coupon::TYPE_FREE_SHIPPING => round($shippingCost, 2),
            default => 0.0,
        };

        if ($coupon->type !== Coupon::TYPE_FREE_SHIPPING && $coupon->max_discount_amount !== null) {
            $discount = min($discount, (float) $coupon->max_discount_amount);
        }

        if ($coupon->type !== Coupon::TYPE_FREE_SHIPPING) {
            $discount = min($discount, $subtotal);
        }

        return max(0, $discount);
    }

    /**
     * @param  list<string>  $productIds
     * @param  list<string>  $categoryIds
     */
    private function syncRules(Coupon $coupon, array $productIds, array $categoryIds): void
    {
        $coupon->rules()->delete();

        foreach ($productIds as $productId) {
            CouponRule::query()->create([
                'id' => (string) Str::uuid(),
                'coupon_id' => $coupon->id,
                'rule_type' => CouponRule::TYPE_PRODUCT,
                'target_id' => $productId,
            ]);
        }

        foreach ($categoryIds as $categoryId) {
            CouponRule::query()->create([
                'id' => (string) Str::uuid(),
                'coupon_id' => $coupon->id,
                'rule_type' => CouponRule::TYPE_CATEGORY,
                'target_id' => $categoryId,
            ]);
        }
    }

    /**
     * @return array{valid: bool, discount_amount: float, code: string, coupon_id: string|null, type: string|null, message: string}
     */
    private function invalidResult(string $code, string $message, ?Coupon $coupon = null): array
    {
        return [
            'valid' => false,
            'discount_amount' => 0.0,
            'code' => $code,
            'coupon_id' => $coupon?->id,
            'type' => $coupon?->type,
            'message' => $message,
        ];
    }
}
