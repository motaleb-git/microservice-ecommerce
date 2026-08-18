<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
    ) {}

    public function index(Request $request): Response
    {
        $paginator = $this->productService->paginate($request->query());

        return ApiResponse::success(
            ProductResource::collection($paginator->items()),
            'Products fetched successfully.',
            [
                'page' => $paginator->currentPage(),
                'limit' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        );
    }

    public function show(string $id): Response
    {
        $product = Str::isUuid($id)
            ? $this->productService->find($id)
            : $this->productService->findBySlug($id);

        return ApiResponse::success(
            new ProductResource($product),
            'Product fetched successfully.',
        );
    }

    public function store(StoreProductRequest $request): Response
    {
        $product = $this->productService->create($request->validated());

        return ApiResponse::success(
            new ProductResource($product),
            'Product created successfully.',
            null,
            201,
        );
    }

    public function update(UpdateProductRequest $request, string $id): Response
    {
        $product = Product::query()->findOrFail($id);
        $updated = $this->productService->update($product, $request->validated());

        return ApiResponse::success(
            new ProductResource($updated),
            'Product updated successfully.',
        );
    }

    public function destroy(string $id): Response
    {
        $product = Product::query()->findOrFail($id);
        $this->productService->delete($product);

        return ApiResponse::success(null, 'Product deleted successfully.');
    }
}
