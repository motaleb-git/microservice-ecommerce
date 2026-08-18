<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Services\CategoryService;
use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService,
    ) {}

    public function index(): Response
    {
        $categories = $this->categoryService->listActive();

        return ApiResponse::success(
            CategoryResource::collection($categories),
            'Categories fetched successfully.',
        );
    }

    public function show(string $id): Response
    {
        $category = $this->categoryService->find($id);

        return ApiResponse::success(
            new CategoryResource($category),
            'Category fetched successfully.',
        );
    }

    public function store(StoreCategoryRequest $request): Response
    {
        $category = $this->categoryService->create($request->validated());

        return ApiResponse::success(
            new CategoryResource($category),
            'Category created successfully.',
            null,
            Response::HTTP_CREATED,
        );
    }

    public function update(UpdateCategoryRequest $request, string $id): Response
    {
        $category = $this->categoryService->find($id, false);
        $updated = $this->categoryService->update($category, $request->validated());

        return ApiResponse::success(
            new CategoryResource($updated),
            'Category updated successfully.',
        );
    }

    public function destroy(string $id): Response
    {
        $category = $this->categoryService->find($id, false);
        $this->categoryService->delete($category);

        return ApiResponse::success(null, 'Category deleted successfully.');
    }
}
