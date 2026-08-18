<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CalculateRatesRequest;
use App\Http\Resources\ShipmentResource;
use App\Http\Resources\ShippingMethodResource;
use App\Http\Resources\TrackingEventResource;
use App\Services\ShippingService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ShippingController extends Controller
{
    public function __construct(
        private readonly ShippingService $shippingService,
    ) {}

    public function methods(): Response
    {
        return ApiResponse::success(
            ShippingMethodResource::collection($this->shippingService->listMethods()),
            'Shipping methods fetched successfully.',
        );
    }

    public function rates(CalculateRatesRequest $request): Response
    {
        $quotes = $this->shippingService->calculateRates($request->validated());

        return ApiResponse::success($quotes, 'Shipping rates calculated successfully.');
    }

    public function showShipment(Request $request, string $id): Response
    {
        $shipment = $this->shippingService->findForUser($this->authUserId($request), $id);

        return ApiResponse::success(
            new ShipmentResource($shipment),
            'Shipment fetched successfully.',
        );
    }

    public function tracking(Request $request, string $id): Response
    {
        $shipment = $this->shippingService->findForUser($this->authUserId($request), $id);

        return ApiResponse::success([
            'shipment_id' => $shipment->id,
            'order_id' => $shipment->order_id,
            'status' => $shipment->status,
            'tracking_number' => $shipment->tracking_number,
            'carrier' => $shipment->carrier,
            'estimated_delivery' => $shipment->estimated_delivery?->toIso8601String(),
            'events' => TrackingEventResource::collection($shipment->trackingEvents),
        ], 'Tracking information fetched successfully.');
    }
}
