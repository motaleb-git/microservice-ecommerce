<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ShippingMethod;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class RateCalculator
{
    /**
     * @param  array{country: string, order_amount?: float|null, weight_kg?: float|null, method_code?: string|null}  $input
     * @return list<array<string, mixed>>
     */
    public function calculate(array $input): array
    {
        $country = strtoupper(trim((string) ($input['country'] ?? '')));
        if ($country === '') {
            throw new UnprocessableEntityHttpException('Destination country is required.');
        }

        $zones = ShippingZone::query()
            ->where('is_active', true)
            ->get();

        $zone = $zones->first(function (ShippingZone $zone) use ($country): bool {
            $countries = array_map('strtoupper', $zone->countries ?? []);

            return in_array($country, $countries, true);
        });

        if ($zone === null) {
            $zone = $zones->first(function (ShippingZone $zone): bool {
                $countries = array_map('strtoupper', $zone->countries ?? []);

                return in_array('*', $countries, true);
            });
        }

        if ($zone === null) {
            throw new UnprocessableEntityHttpException('No shipping zone covers the destination country.');
        }

        $orderAmount = round((float) ($input['order_amount'] ?? 0), 2);
        $weightKg = max(0, (float) ($input['weight_kg'] ?? 1));
        $methodCode = $input['method_code'] ?? null;

        $methodsQuery = ShippingMethod::query()
            ->where('is_active', true)
            ->orderBy('sort_order');

        if ($methodCode !== null && $methodCode !== '') {
            $methodsQuery->where('code', $methodCode);
        }

        $methods = $methodsQuery->get();
        $quotes = [];

        foreach ($methods as $method) {
            /** @var ShippingRate|null $rate */
            $rate = ShippingRate::query()
                ->where('shipping_method_id', $method->id)
                ->where('shipping_zone_id', $zone->id)
                ->where('is_active', true)
                ->first();

            if ($rate === null) {
                continue;
            }

            if ($rate->min_order_amount !== null && $orderAmount < (float) $rate->min_order_amount) {
                continue;
            }

            if ($rate->max_order_amount !== null && $orderAmount > (float) $rate->max_order_amount) {
                continue;
            }

            $amount = round((float) $rate->base_rate + ((float) $rate->per_kg_rate * $weightKg), 2);

            $quotes[] = [
                'method_id' => $method->id,
                'method_code' => $method->code,
                'method_name' => $method->name,
                'carrier' => $method->carrier,
                'zone_code' => $zone->code,
                'zone_name' => $zone->name,
                'amount' => $amount,
                'currency' => $rate->currency,
                'estimated_days_min' => $method->estimated_days_min,
                'estimated_days_max' => $method->estimated_days_max,
                'estimated_delivery' => now()->addDays($method->estimated_days_max)->toIso8601String(),
            ];
        }

        if ($quotes === []) {
            throw new UnprocessableEntityHttpException('No shipping rates available for the destination.');
        }

        return $quotes;
    }
}
