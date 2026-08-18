<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\AdjustStockRequest;
use App\Http\Resources\StockLevelResource;
use App\Http\Resources\WarehouseResource;
use App\Services\StockService;
use App\Services\WarehouseService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class InventoryController extends Controller
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly WarehouseService $warehouseService,
    ) {}

    public function productStock(string $sku): Response
    {
        $levels = $this->stockService->stockBySku($sku);

        return ApiResponse::success(
            StockLevelResource::collection($levels),
            'Product stock fetched successfully.',
        );
    }

    public function warehouses(): Response
    {
        $warehouses = $this->warehouseService->listActive();

        return ApiResponse::success(
            WarehouseResource::collection($warehouses),
            'Warehouses fetched successfully.',
        );
    }

    public function adjust(AdjustStockRequest $request): Response
    {
        /** @var array<string, mixed> $authUser */
        $authUser = $request->attributes->get('auth_user', []);

        $payload = $request->validated();
        $payload['created_by'] = $authUser['user_id'] ?? null;

        $stockLevel = $this->stockService->adjust($payload);

        return ApiResponse::success(
            new StockLevelResource($stockLevel->load('warehouse')),
            'Stock adjusted successfully.',
        );
    }
}
