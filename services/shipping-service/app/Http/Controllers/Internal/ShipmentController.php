<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\CalculateRatesRequest;
use App\Http\Requests\CreateShipmentRequest;
use App\Http\Requests\UpdateShipmentStatusRequest;
use App\Http\Resources\ShipmentResource;
use App\Services\ShippingService;
use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShippingService $shippingService,
    ) {}

    public function create(CreateShipmentRequest $request): Response
    {
        $shipment = $this->shippingService->createShipment(
            $request->validated(),
            $request->headers->get('Idempotency-Key'),
        );

        return ApiResponse::success(
            new ShipmentResource($shipment),
            'Shipment created successfully.',
            null,
            201,
        );
    }

    public function updateStatus(UpdateShipmentStatusRequest $request, string $id): Response
    {
        $validated = $request->validated();

        $shipment = $this->shippingService->updateStatus(
            $id,
            $validated['status'],
            $validated['description'] ?? null,
            $validated['location'] ?? null,
            $validated['tracking_number'] ?? null,
        );

        return ApiResponse::success(
            new ShipmentResource($shipment),
            'Shipment status updated successfully.',
        );
    }

    public function show(string $id): Response
    {
        $shipment = $this->shippingService->find($id);

        return ApiResponse::success(
            new ShipmentResource($shipment),
            'Shipment fetched successfully.',
        );
    }

    public function calculateRates(CalculateRatesRequest $request): Response
    {
        $quotes = $this->shippingService->calculateRates($request->validated());

        return ApiResponse::success($quotes, 'Shipping rates calculated successfully.');
    }
}
