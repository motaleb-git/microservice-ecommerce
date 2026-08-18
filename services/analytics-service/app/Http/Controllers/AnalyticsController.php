<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AnalyticsController
{
    public function __construct(
        private readonly AnalyticsService $analyticsService,
    ) {}

    public function dashboard(): Response
    {
        return ApiResponse::success(
            $this->analyticsService->dashboard(),
            'Dashboard analytics fetched successfully.',
        );
    }

    public function revenue(Request $request): Response
    {
        return ApiResponse::success(
            $this->analyticsService->revenue(
                $request->query('from'),
                $request->query('to'),
            ),
            'Revenue analytics fetched successfully.',
        );
    }

    public function orders(Request $request): Response
    {
        return ApiResponse::success(
            $this->analyticsService->orders(
                $request->query('from'),
                $request->query('to'),
            ),
            'Order analytics fetched successfully.',
        );
    }

    public function customers(Request $request): Response
    {
        return ApiResponse::success(
            $this->analyticsService->customers(
                $request->query('from'),
                $request->query('to'),
            ),
            'Customer analytics fetched successfully.',
        );
    }

    public function topProducts(Request $request): Response
    {
        return ApiResponse::success(
            $this->analyticsService->topProducts((int) $request->query('limit', 10)),
            'Top products fetched successfully.',
        );
    }

    public function topCategories(Request $request): Response
    {
        return ApiResponse::success(
            $this->analyticsService->topCategories((int) $request->query('limit', 10)),
            'Top categories fetched successfully.',
        );
    }

    public function dailySales(Request $request): Response
    {
        return ApiResponse::success(
            $this->analyticsService->dailySales(
                $request->query('from'),
                $request->query('to'),
            ),
            'Daily sales fetched successfully.',
        );
    }

    public function monthlySales(Request $request): Response
    {
        return ApiResponse::success(
            $this->analyticsService->monthlySales(
                $request->query('from'),
                $request->query('to'),
            ),
            'Monthly sales fetched successfully.',
        );
    }
}
