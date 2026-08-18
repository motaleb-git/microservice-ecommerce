<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function show(string $id): Response
    {
        return ApiResponse::success(
            $this->cartService->getForCheckout($id),
            'Cart fetched successfully.',
        );
    }

    public function checkout(string $id): Response
    {
        return ApiResponse::success(
            $this->cartService->checkout($id),
            'Cart checked out successfully.',
        );
    }
}
