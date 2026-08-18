<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Shipment */
final class ShipmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'user_id' => $this->user_id,
            'status' => $this->status,
            'carrier' => $this->carrier,
            'tracking_number' => $this->tracking_number,
            'shipping_cost' => (float) $this->shipping_cost,
            'currency' => $this->currency,
            'shipping_address' => $this->shipping_address,
            'estimated_delivery' => $this->estimated_delivery?->toIso8601String(),
            'shipped_at' => $this->shipped_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'method' => new ShippingMethodResource($this->whenLoaded('method')),
            'tracking_events' => TrackingEventResource::collection($this->whenLoaded('trackingEvents')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
