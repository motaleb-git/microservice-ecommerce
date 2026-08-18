<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\AddCartItemRequest;
use App\Http\Requests\ApplyCouponRequest;
use App\Http\Requests\MergeCartRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Services\CartService;
use App\Support\ApiResponse;
use App\Support\CartContext;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function show(Request $request): Response
    {
        return $this->cartResponse(
            $this->cartService->show($this->context($request)),
            'Cart fetched successfully.',
        );
    }

    public function addItem(AddCartItemRequest $request): Response
    {
        return $this->cartResponse(
            $this->cartService->addItem($this->context($request), $request->validated()),
            'Item added to cart successfully.',
            201,
        );
    }

    public function updateItem(UpdateCartItemRequest $request, string $id): Response
    {
        return $this->cartResponse(
            $this->cartService->updateItem($this->context($request), $id, (int) $request->validated('quantity')),
            'Cart item updated successfully.',
        );
    }

    public function removeItem(Request $request, string $id): Response
    {
        return $this->cartResponse(
            $this->cartService->removeItem($this->context($request), $id),
            'Cart item removed successfully.',
        );
    }

    public function clear(Request $request): Response
    {
        return $this->cartResponse(
            $this->cartService->clear($this->context($request)),
            'Cart cleared successfully.',
        );
    }

    public function applyCoupon(ApplyCouponRequest $request): Response
    {
        return $this->cartResponse(
            $this->cartService->applyCoupon($this->context($request), $request->validated('code')),
            'Coupon applied successfully.',
        );
    }

    public function removeCoupon(Request $request): Response
    {
        return $this->cartResponse(
            $this->cartService->removeCoupon($this->context($request)),
            'Coupon removed successfully.',
        );
    }

    public function merge(MergeCartRequest $request): Response
    {
        return $this->cartResponse(
            $this->cartService->mergeGuestCart(
                $this->context($request),
                $request->validated('guest_token'),
            ),
            'Guest cart merged successfully.',
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function cartResponse(array $payload, string $message, int $status = 200): Response
    {
        $response = ApiResponse::success($payload, $message, null, $status);

        if (($payload['guest_token'] ?? null) !== null && ! ($payload['is_authenticated'] ?? false)) {
            $response->headers->set(
                (string) config('cart.guest_token_header', 'X-Guest-Cart-Token'),
                (string) $payload['guest_token'],
            );
        }

        return $response;
    }

    private function context(Request $request): CartContext
    {
        /** @var CartContext $context */
        $context = $request->attributes->get('cart_context');

        return $context;
    }
}
