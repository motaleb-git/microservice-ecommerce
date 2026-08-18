<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SearchService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SearchController
{
    public function __construct(
        private readonly SearchService $searchService,
    ) {}

    public function products(Request $request): Response
    {
        $result = $this->searchService->searchProducts($request->query());

        return ApiResponse::success(
            $result['hits'],
            'Products fetched successfully.',
            [
                'page' => $result['page'],
                'limit' => $result['limit'],
                'total' => $result['total'],
                'facets' => $result['facets'],
            ],
        );
    }

    public function autocomplete(Request $request): Response
    {
        $suggestions = $this->searchService->autocomplete(
            (string) $request->query('q', ''),
            (int) $request->query('limit', 10),
        );

        return ApiResponse::success($suggestions, 'Autocomplete results fetched successfully.');
    }

    public function suggestions(Request $request): Response
    {
        $suggestions = $this->searchService->suggestions(
            (string) $request->query('q', ''),
            (int) $request->query('limit', 5),
        );

        return ApiResponse::success($suggestions, 'Suggestions fetched successfully.');
    }
}
