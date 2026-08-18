<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeductStockRequest;
use App\Http\Requests\ReleaseStockRequest;
use App\Http\Requests\ReserveStockRequest;
use App\Http\Requests\TransferStockRequest;
use App\Http\Resources\StockReservationResource;
use App\Http\Resources\StockTransferResource;
use App\Services\StockService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class StockController extends Controller
{
    public function __construct(
        private readonly StockService $stockService,
    ) {}

    public function check(Request $request): Response
    {
        $request->validate([
            'sku' => ['required', 'string', 'max:100'],
            'quantity' => ['required', 'integer', 'min:1'],
            'warehouse_id' => ['nullable', 'uuid', 'exists:warehouses,id'],
        ]);

        $result = $this->stockService->checkAvailability(
            (string) $request->query('sku'),
            (int) $request->query('quantity'),
            $request->query('warehouse_id'),
        );

        return ApiResponse::success($result, 'Stock availability checked successfully.');
    }

    public function reserve(ReserveStockRequest $request): Response
    {
        $reservation = $this->stockService->reserve($request->validated());

        return ApiResponse::success(
            new StockReservationResource($reservation),
            'Stock reserved successfully.',
            null,
            201,
        );
    }

    public function release(ReleaseStockRequest $request): Response
    {
        $reservation = $this->stockService->release($request->validated());

        return ApiResponse::success(
            new StockReservationResource($reservation),
            'Stock released successfully.',
        );
    }

    public function deduct(DeductStockRequest $request): Response
    {
        $reservation = $this->stockService->deduct($request->validated());

        return ApiResponse::success(
            new StockReservationResource($reservation),
            'Stock deducted successfully.',
        );
    }

    public function transfer(TransferStockRequest $request): Response
    {
        $transfer = $this->stockService->transfer($request->validated());

        return ApiResponse::success(
            new StockTransferResource($transfer),
            'Stock transferred successfully.',
            null,
            201,
        );
    }
}
