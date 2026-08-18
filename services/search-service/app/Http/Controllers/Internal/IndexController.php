<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Requests\BulkIndexProductsRequest;
use App\Http\Requests\ConsumeEventRequest;
use App\Services\SearchService;
use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class IndexController
{
    public function __construct(
        private readonly SearchService $searchService,
    ) {}

    public function bulkIndex(BulkIndexProductsRequest $request): Response
    {
        $count = $this->searchService->bulkIndex($request->validated('products'));

        return ApiResponse::success([
            'indexed' => $count,
        ], 'Products indexed successfully.', null, 202);
    }

    public function delete(string $id): Response
    {
        $this->searchService->deleteProduct($id);

        return ApiResponse::success(null, 'Product removed from index.');
    }

    public function consumeEvent(ConsumeEventRequest $request): Response
    {
        $result = $this->searchService->consumeEvent($request->validated());

        return ApiResponse::success($result, 'Event consumed successfully.', null, 202);
    }
}
