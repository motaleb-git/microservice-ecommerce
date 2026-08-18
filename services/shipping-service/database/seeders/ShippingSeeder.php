<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ShippingMethod;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ShippingSeeder extends Seeder
{
    public function run(): void
    {
        $standard = ShippingMethod::query()->create([
            'id' => (string) Str::uuid(),
            'code' => 'standard',
            'name' => 'Standard Shipping',
            'carrier' => 'Acme Logistics',
            'description' => 'Economy ground shipping',
            'estimated_days_min' => 5,
            'estimated_days_max' => 8,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $express = ShippingMethod::query()->create([
            'id' => (string) Str::uuid(),
            'code' => 'express',
            'name' => 'Express Shipping',
            'carrier' => 'Acme Express',
            'description' => 'Faster delivery',
            'estimated_days_min' => 2,
            'estimated_days_max' => 3,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $overnight = ShippingMethod::query()->create([
            'id' => (string) Str::uuid(),
            'code' => 'overnight',
            'name' => 'Overnight Shipping',
            'carrier' => 'Acme Air',
            'description' => 'Next-day delivery',
            'estimated_days_min' => 1,
            'estimated_days_max' => 1,
            'is_active' => true,
            'sort_order' => 3,
        ]);

        $domestic = ShippingZone::query()->create([
            'id' => (string) Str::uuid(),
            'code' => 'US_DOMESTIC',
            'name' => 'United States',
            'countries' => ['US'],
            'is_active' => true,
        ]);

        $international = ShippingZone::query()->create([
            'id' => (string) Str::uuid(),
            'code' => 'INTERNATIONAL',
            'name' => 'International',
            'countries' => ['*'],
            'is_active' => true,
        ]);

        $rates = [
            [$standard->id, $domestic->id, 10.00, 1.50],
            [$express->id, $domestic->id, 24.00, 2.50],
            [$overnight->id, $domestic->id, 49.00, 0.00],
            [$standard->id, $international->id, 28.00, 3.00],
            [$express->id, $international->id, 55.00, 4.00],
        ];

        foreach ($rates as [$methodId, $zoneId, $base, $perKg]) {
            ShippingRate::query()->create([
                'id' => (string) Str::uuid(),
                'shipping_method_id' => $methodId,
                'shipping_zone_id' => $zoneId,
                'base_rate' => $base,
                'per_kg_rate' => $perKg,
                'currency' => 'USD',
                'is_active' => true,
            ]);
        }
    }
}
