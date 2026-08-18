<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\CartCheckedOut;
use App\Models\Cart;
use App\Models\CartItem;
use App\Services\Clients\CatalogClient;
use App\Services\Clients\CouponClient;
use App\Services\Clients\InventoryClient;
use App\Support\CartContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class CartService
{
    public function __construct(
        private readonly CatalogClient $catalogClient,
        private readonly InventoryClient $inventoryClient,
        private readonly CouponClient $couponClient,
        private readonly CartTotalsCalculator $totalsCalculator,
        private readonly GuestCartStore $guestCartStore,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function show(CartContext $context): array
    {
        $cart = $this->findActiveCart($context);

        if ($cart === null) {
            return $this->emptyCartPayload($context);
        }

        return $this->presentCart($cart, $context);
    }

    /**
     * @param  array{product_id: string, variant_id?: string|null, quantity: int}  $payload
     * @return array<string, mixed>
     */
    public function addItem(CartContext $context, array $payload): array
    {
        return DB::transaction(function () use ($context, $payload): array {
            $cart = $this->getOrCreateCart($context);
            $pricing = $this->catalogClient->fetchPrice(
                $payload['product_id'],
                $payload['variant_id'] ?? null,
            );

            if (! $this->inventoryClient->isAvailable($pricing['sku'], $payload['quantity'])) {
                throw new UnprocessableEntityHttpException('Requested quantity is not available.');
            }

            $existingItem = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_id', $payload['product_id'])
                ->where('variant_id', $payload['variant_id'] ?? null)
                ->first();

            if ($existingItem !== null) {
                $newQuantity = $existingItem->quantity + $payload['quantity'];

                if (! $this->inventoryClient->isAvailable($pricing['sku'], $newQuantity)) {
                    throw new UnprocessableEntityHttpException('Requested quantity is not available.');
                }

                $existingItem->update([
                    'quantity' => $newQuantity,
                    'unit_price' => $pricing['price'],
                    'compare_at_price' => $pricing['compare_at_price'],
                    'line_total' => round($pricing['price'] * $newQuantity, 2),
                    'sku' => $pricing['sku'],
                    'product_name' => $pricing['name'],
                ]);
            } else {
                CartItem::query()->create([
                    'cart_id' => $cart->id,
                    'product_id' => $payload['product_id'],
                    'variant_id' => $payload['variant_id'] ?? null,
                    'sku' => $pricing['sku'],
                    'product_name' => $pricing['name'],
                    'quantity' => $payload['quantity'],
                    'unit_price' => $pricing['price'],
                    'compare_at_price' => $pricing['compare_at_price'],
                    'line_total' => round($pricing['price'] * $payload['quantity'], 2),
                ]);
            }

            $this->refreshCouponDiscount($cart->fresh('items'));

            return $this->presentCart($cart->fresh('items'), $context);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function updateItem(CartContext $context, string $itemId, int $quantity): array
    {
        return DB::transaction(function () use ($context, $itemId, $quantity): array {
            $cart = $this->getOrCreateCart($context);
            $item = CartItem::query()->where('cart_id', $cart->id)->findOrFail($itemId);

            if (! $this->inventoryClient->isAvailable($item->sku, $quantity)) {
                throw new UnprocessableEntityHttpException('Requested quantity is not available.');
            }

            $item->update([
                'quantity' => $quantity,
                'line_total' => round((float) $item->unit_price * $quantity, 2),
            ]);

            $this->refreshCouponDiscount($cart->fresh('items'));

            return $this->presentCart($cart->fresh('items'), $context);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function removeItem(CartContext $context, string $itemId): array
    {
        return DB::transaction(function () use ($context, $itemId): array {
            $cart = $this->getOrCreateCart($context);
            $item = CartItem::query()->where('cart_id', $cart->id)->findOrFail($itemId);
            $item->delete();

            $this->refreshCouponDiscount($cart->fresh('items'));

            return $this->presentCart($cart->fresh('items'), $context);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function clear(CartContext $context): array
    {
        return DB::transaction(function () use ($context): array {
            $cart = $this->findActiveCart($context);

            if ($cart !== null) {
                $cart->items()->delete();
                $cart->update([
                    'coupon_code' => null,
                    'coupon_discount' => 0,
                ]);
            }

            return $this->show($context);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function applyCoupon(CartContext $context, string $code): array
    {
        return DB::transaction(function () use ($context, $code): array {
            $cart = $this->getOrCreateCart($context);
            $cart->load('items');

            if ($cart->items->isEmpty()) {
                throw new UnprocessableEntityHttpException('Cannot apply a coupon to an empty cart.');
            }

            $subtotal = (float) $cart->items->sum('line_total');
            $validation = $this->couponClient->validate($code, $subtotal);

            if (! $validation['valid']) {
                throw new UnprocessableEntityHttpException('Coupon is invalid.');
            }

            $cart->update([
                'coupon_code' => $validation['code'],
                'coupon_discount' => $validation['discount_amount'],
            ]);

            return $this->presentCart($cart->fresh('items'), $context);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function removeCoupon(CartContext $context): array
    {
        return DB::transaction(function () use ($context): array {
            $cart = $this->findActiveCart($context);

            if ($cart === null) {
                return $this->emptyCartPayload($context);
            }

            $cart->update([
                'coupon_code' => null,
                'coupon_discount' => 0,
            ]);

            return $this->presentCart($cart->fresh('items'), $context);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function mergeGuestCart(CartContext $context, string $guestToken): array
    {
        if (! $context->isAuthenticated()) {
            throw new UnprocessableEntityHttpException('Authentication is required to merge carts.');
        }

        return DB::transaction(function () use ($context, $guestToken): array {
            $guestCart = Cart::query()
                ->where('guest_token', $guestToken)
                ->where('status', Cart::STATUS_ACTIVE)
                ->with('items')
                ->first();

            if ($guestCart === null || $guestCart->items->isEmpty()) {
                return $this->show($context);
            }

            $userCart = $this->getOrCreateCart($context);

            foreach ($guestCart->items as $guestItem) {
                $existingItem = CartItem::query()
                    ->where('cart_id', $userCart->id)
                    ->where('product_id', $guestItem->product_id)
                    ->where('variant_id', $guestItem->variant_id)
                    ->first();

                $targetQuantity = $guestItem->quantity + ($existingItem?->quantity ?? 0);

                if (! $this->inventoryClient->isAvailable($guestItem->sku, $targetQuantity)) {
                    throw new UnprocessableEntityHttpException('Requested quantity is not available.');
                }

                $pricing = $this->catalogClient->fetchPrice($guestItem->product_id, $guestItem->variant_id);

                if ($existingItem !== null) {
                    $existingItem->update([
                        'quantity' => $targetQuantity,
                        'unit_price' => $pricing['price'],
                        'compare_at_price' => $pricing['compare_at_price'],
                        'line_total' => round($pricing['price'] * $targetQuantity, 2),
                        'sku' => $pricing['sku'],
                        'product_name' => $pricing['name'],
                    ]);
                } else {
                    CartItem::query()->create([
                        'cart_id' => $userCart->id,
                        'product_id' => $guestItem->product_id,
                        'variant_id' => $guestItem->variant_id,
                        'sku' => $pricing['sku'],
                        'product_name' => $pricing['name'],
                        'quantity' => $guestItem->quantity,
                        'unit_price' => $pricing['price'],
                        'compare_at_price' => $pricing['compare_at_price'],
                        'line_total' => round($pricing['price'] * $guestItem->quantity, 2),
                    ]);
                }
            }

            $guestCart->items()->delete();
            $guestCart->update(['status' => Cart::STATUS_CHECKED_OUT]);
            $this->guestCartStore->forget($guestToken);
            $this->refreshCouponDiscount($userCart->fresh('items'));

            return $this->presentCart($userCart->fresh('items'), $context);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function getForCheckout(string $cartId): array
    {
        $cart = Cart::query()
            ->with('items')
            ->where('status', Cart::STATUS_ACTIVE)
            ->findOrFail($cartId);

        return $this->presentCart($cart, new CartContext($cart->auth_user_id, $cart->guest_token));
    }

    /**
     * @return array<string, mixed>
     */
    public function checkout(string $cartId): array
    {
        return DB::transaction(function () use ($cartId): array {
            $cart = Cart::query()->with('items')->lockForUpdate()->findOrFail($cartId);

            if ($cart->status !== Cart::STATUS_ACTIVE) {
                throw new ConflictHttpException('Cart is not available for checkout.');
            }

            if ($cart->items->isEmpty()) {
                throw new UnprocessableEntityHttpException('Cannot checkout an empty cart.');
            }

            if ($cart->auth_user_id === null) {
                throw new UnprocessableEntityHttpException('Checkout requires an authenticated user.');
            }

            foreach ($cart->items as $item) {
                if (! $this->inventoryClient->isAvailable($item->sku, $item->quantity)) {
                    throw new UnprocessableEntityHttpException('One or more items are no longer available.');
                }
            }

            $totals = $this->totalsCalculator->calculate($cart);

            $cart->update([
                'status' => Cart::STATUS_CHECKED_OUT,
                'checked_out_at' => now(),
            ]);

            if ($cart->guest_token !== null) {
                $this->guestCartStore->forget($cart->guest_token);
            }

            CartCheckedOut::dispatch(
                $cart->id,
                $cart->auth_user_id,
                $totals['item_count'],
                $totals['subtotal'],
            );

            return $this->presentCart($cart->fresh('items'), new CartContext($cart->auth_user_id));
        });
    }

    private function getOrCreateCart(CartContext $context): Cart
    {
        $cart = $this->findActiveCart($context);

        if ($cart !== null) {
            return $cart;
        }

        if ($context->isAuthenticated()) {
            return Cart::query()->create([
                'auth_user_id' => $context->authUserId,
                'status' => Cart::STATUS_ACTIVE,
                'currency' => config('cart.currency', 'USD'),
            ]);
        }

        $guestToken = $context->guestToken ?? (string) Str::uuid();

        $cart = Cart::query()->create([
            'guest_token' => $guestToken,
            'status' => Cart::STATUS_ACTIVE,
            'currency' => config('cart.currency', 'USD'),
            'expires_at' => now()->addSeconds((int) config('cart.guest_ttl_seconds', 604800)),
        ]);

        $this->guestCartStore->remember($guestToken, $cart->id);

        return $cart;
    }

    private function findActiveCart(CartContext $context): ?Cart
    {
        if ($context->isAuthenticated()) {
            return Cart::query()
                ->with('items')
                ->where('auth_user_id', $context->authUserId)
                ->where('status', Cart::STATUS_ACTIVE)
                ->first();
        }

        if ($context->guestToken === null) {
            return null;
        }

        return Cart::query()
            ->with('items')
            ->where('guest_token', $context->guestToken)
            ->where('status', Cart::STATUS_ACTIVE)
            ->first();
    }

    private function refreshCouponDiscount(Cart $cart): void
    {
        if ($cart->coupon_code === null) {
            return;
        }

        if ($cart->items->isEmpty()) {
            $cart->update([
                'coupon_code' => null,
                'coupon_discount' => 0,
            ]);

            return;
        }

        $subtotal = (float) $cart->items->sum('line_total');
        $validation = $this->couponClient->validate($cart->coupon_code, $subtotal);

        if (! $validation['valid']) {
            $cart->update([
                'coupon_code' => null,
                'coupon_discount' => 0,
            ]);

            return;
        }

        $cart->update(['coupon_discount' => $validation['discount_amount']]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentCart(Cart $cart, CartContext $context): array
    {
        $totals = $this->totalsCalculator->calculate($cart);

        return [
            'cart' => [
                'id' => $cart->id,
                'auth_user_id' => $cart->auth_user_id,
                'status' => $cart->status,
                'currency' => $cart->currency,
                'coupon_code' => $cart->coupon_code,
            ],
            'items' => $cart->items->map(fn (CartItem $item): array => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'variant_id' => $item->variant_id,
                'sku' => $item->sku,
                'product_name' => $item->product_name,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'compare_at_price' => $item->compare_at_price !== null ? (float) $item->compare_at_price : null,
                'line_total' => (float) $item->line_total,
            ])->values()->all(),
            'totals' => $totals,
            'guest_token' => $cart->guest_token,
            'is_authenticated' => $context->isAuthenticated(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyCartPayload(CartContext $context): array
    {
        return [
            'cart' => null,
            'items' => [],
            'totals' => [
                'subtotal' => 0.0,
                'discount' => 0.0,
                'tax' => 0.0,
                'shipping_estimate' => 0.0,
                'total' => 0.0,
                'currency' => config('cart.currency', 'USD'),
                'item_count' => 0,
            ],
            'guest_token' => $context->guestToken,
            'is_authenticated' => $context->isAuthenticated(),
        ];
    }
}
