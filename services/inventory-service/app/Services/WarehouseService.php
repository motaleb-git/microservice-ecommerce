<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class WarehouseService
{
    /**
     * @return Collection<int, Warehouse>
     */
    public function listActive(): Collection
    {
        return Warehouse::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function resolveWarehouse(?string $warehouseId = null): Warehouse
    {
        if ($warehouseId !== null) {
            return Warehouse::query()
                ->where('is_active', true)
                ->findOrFail($warehouseId);
        }

        $default = Warehouse::query()
            ->where('is_active', true)
            ->where('is_default', true)
            ->first();

        if ($default === null) {
            throw new NotFoundHttpException('Default warehouse not configured.');
        }

        return $default;
    }
}
