<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyPurchaseRequest;
use App\Services\ReviewService;
use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviewService,
    ) {}

    public function summary(string $productId): Response
    {
        return ApiResponse::success(
            $this->reviewService->summary($productId),
            'Rating summary fetched successfully.',
        );
    }

    public function verifyPurchase(VerifyPurchaseRequest $request): Response
    {
        $result = $this->reviewService->verifyPurchase(
            $request->validated('user_id'),
            $request->validated('product_id'),
        );

        return ApiResponse::success($result, 'Purchase verification completed.');
    }
}
