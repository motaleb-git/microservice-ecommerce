<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreBrandRequest;
use App\Http\Requests\UpdateBrandRequest;
use App\Http\Resources\BrandResource;
use App\Services\BrandService;
use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class BrandController extends Controller
{
    public function __construct(
        private readonly BrandService $brandService,
    ) {}

    public function index(): Response
    {
        $brands = $this->brandService->listActive();

        return ApiResponse::success(
            BrandResource::collection($brands),
            'Brands fetched successfully.',
        );
    }

    public function show(string $id): Response
    {
        $brand = $this->brandService->find($id);

        return ApiResponse::success(
            new BrandResource($brand),
            'Brand fetched successfully.',
        );
    }

    public function store(StoreBrandRequest $request): Response
    {
        $brand = $this->brandService->create($request->validated());

        return ApiResponse::success(
            new BrandResource($brand),
            'Brand created successfully.',
            null,
            Response::HTTP_CREATED,
        );
    }

    public function update(UpdateBrandRequest $request, string $id): Response
    {
        $brand = $this->brandService->find($id);
        $updated = $this->brandService->update($brand, $request->validated());

        return ApiResponse::success(
            new BrandResource($updated),
            'Brand updated successfully.',
        );
    }

    public function destroy(string $id): Response
    {
        $brand = $this->brandService->find($id);
        $this->brandService->delete($brand);

        return ApiResponse::success(null, 'Brand deleted successfully.');
    }
}
