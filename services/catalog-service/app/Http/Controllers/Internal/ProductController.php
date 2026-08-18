<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Services\ProductService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
    ) {}

    public function show(string $id): Response
    {
        $product = $this->productService->find($id, includeInactive: true);

        return ApiResponse::success(
            new ProductResource($product),
            'Product fetched successfully.',
        );
    }

    public function bulk(Request $request): Response
    {
        $ids = array_values(array_filter((array) $request->query('ids', [])));

        if ($ids === []) {
            return ApiResponse::error('Product IDs are required.', ['ids' => ['At least one product ID is required.']], 422);
        }

        $products = $this->productService->findMany($ids);

        return ApiResponse::success(
            ProductResource::collection($products),
            'Products fetched successfully.',
        );
    }

    public function price(string $id, Request $request): Response
    {
        $price = $this->productService->currentPrice($id, $request->query('variant_id'));

        return ApiResponse::success($price, 'Product price fetched successfully.');
    }
}
