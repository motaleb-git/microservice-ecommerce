<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ModerateReviewRequest;
use App\Http\Requests\ReportReviewRequest;
use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Services\ReviewService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviewService,
    ) {}

    public function productReviews(Request $request, string $productId): Response
    {
        $paginator = $this->reviewService->listForProduct(
            $productId,
            (int) $request->query('limit', 20),
        );

        return ApiResponse::success(
            ReviewResource::collection($paginator->items()),
            'Product reviews fetched successfully.',
            [
                'page' => $paginator->currentPage(),
                'limit' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        );
    }

    public function store(StoreReviewRequest $request): Response
    {
        $review = $this->reviewService->create($this->authUserId($request), $request->validated());

        return ApiResponse::success(new ReviewResource($review), 'Review submitted successfully.', null, 201);
    }

    public function update(UpdateReviewRequest $request, string $id): Response
    {
        $review = $this->reviewService->update($this->authUserId($request), $id, $request->validated());

        return ApiResponse::success(new ReviewResource($review), 'Review updated successfully.');
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->reviewService->delete($this->authUserId($request), $id);

        return ApiResponse::success(null, 'Review deleted successfully.');
    }

    public function helpful(Request $request, string $id): Response
    {
        $review = $this->reviewService->markHelpful($this->authUserId($request), $id);

        return ApiResponse::success(new ReviewResource($review), 'Review marked as helpful.');
    }

    public function report(ReportReviewRequest $request, string $id): Response
    {
        $report = $this->reviewService->report(
            $this->authUserId($request),
            $id,
            $request->validated('reason'),
        );

        return ApiResponse::success([
            'report_id' => $report->id,
            'status' => $report->status,
        ], 'Review reported successfully.', null, 201);
    }

    public function index(Request $request): Response
    {
        $paginator = $this->reviewService->listAll(
            (int) $request->query('limit', 20),
            $request->query('status'),
        );

        return ApiResponse::success(
            ReviewResource::collection($paginator->items()),
            'Reviews fetched successfully.',
            [
                'page' => $paginator->currentPage(),
                'limit' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        );
    }

    public function moderate(ModerateReviewRequest $request, string $id): Response
    {
        $review = $this->reviewService->moderate(
            $this->authUserId($request),
            $id,
            $request->validated('status'),
            $request->validated('note'),
        );

        return ApiResponse::success(new ReviewResource($review), 'Review moderated successfully.');
    }
}
