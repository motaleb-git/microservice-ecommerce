<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\LowStockAlert;
use App\Events\StockDeducted;
use App\Events\StockReleased;
use App\Events\StockReserved;
use App\Exceptions\InsufficientStockException;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\StockReservationItem;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class StockService
{
    public function __construct(
        private readonly WarehouseService $warehouseService,
    ) {}

    /**
     * @return array{sku: string, warehouse_id: string, requested_quantity: int, available_quantity: int, is_available: bool}
     */
    public function checkAvailability(string $sku, int $quantity, ?string $warehouseId = null): array
    {
        $warehouse = $this->warehouseService->resolveWarehouse($warehouseId);
        $stockLevel = StockLevel::query()
            ->where('warehouse_id', $warehouse->id)
            ->where('sku', $sku)
            ->first();

        $available = $stockLevel?->availableQuantity() ?? 0;

        return [
            'sku' => $sku,
            'warehouse_id' => $warehouse->id,
            'requested_quantity' => $quantity,
            'available_quantity' => $available,
            'is_available' => $available >= $quantity,
        ];
    }

    /**
     * @param  array{order_id: string, items: list<array{sku: string, quantity: int, warehouse_id?: string}>, expires_at?: string|null}  $payload
     */
    public function reserve(array $payload): StockReservation
    {
        return DB::transaction(function () use ($payload): StockReservation {
            $existing = StockReservation::query()
                ->where('order_id', $payload['order_id'])
                ->where('status', StockReservation::STATUS_ACTIVE)
                ->with('items')
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $reservation = StockReservation::query()->create([
                'order_id' => $payload['order_id'],
                'status' => StockReservation::STATUS_ACTIVE,
                'expires_at' => $payload['expires_at'] ?? null,
            ]);

            foreach ($payload['items'] as $item) {
                $warehouse = $this->warehouseService->resolveWarehouse($item['warehouse_id'] ?? null);
                $stockLevel = $this->lockStockLevel($warehouse->id, $item['sku']);

                if ($stockLevel->availableQuantity() < $item['quantity']) {
                    throw new InsufficientStockException('Insufficient stock for SKU '.$item['sku'].'.');
                }

                $stockLevel->reserved_quantity += $item['quantity'];
                $stockLevel->save();

                StockReservationItem::query()->create([
                    'reservation_id' => $reservation->id,
                    'warehouse_id' => $warehouse->id,
                    'sku' => $item['sku'],
                    'quantity' => $item['quantity'],
                ]);

                $this->recordMovement(
                    warehouseId: $warehouse->id,
                    sku: $item['sku'],
                    type: StockMovement::TYPE_RESERVE,
                    quantityChange: $item['quantity'],
                    quantityAfter: $stockLevel->quantity,
                    referenceType: 'reservation',
                    referenceId: $reservation->id,
                );
            }

            $reservation->load('items');
            StockReserved::dispatch($reservation);

            return $reservation;
        });
    }

    /**
     * @param  array{reservation_id?: string, order_id?: string, reason: string}  $payload
     */
    public function release(array $payload): StockReservation
    {
        return DB::transaction(function () use ($payload): StockReservation {
            $reservation = $this->findActiveReservation($payload);

            foreach ($reservation->items as $item) {
                $stockLevel = $this->lockStockLevel($item->warehouse_id, $item->sku);
                $stockLevel->reserved_quantity = max(0, $stockLevel->reserved_quantity - $item->quantity);
                $stockLevel->save();

                $this->recordMovement(
                    warehouseId: $item->warehouse_id,
                    sku: $item->sku,
                    type: StockMovement::TYPE_RELEASE,
                    quantityChange: -$item->quantity,
                    quantityAfter: $stockLevel->quantity,
                    referenceType: 'reservation',
                    referenceId: $reservation->id,
                    notes: $payload['reason'],
                );
            }

            $reservation->update(['status' => StockReservation::STATUS_RELEASED]);

            StockReleased::dispatch(
                $reservation->id,
                $reservation->order_id,
                $payload['reason'],
            );

            return $reservation->fresh('items');
        });
    }

    /**
     * @param  array{reservation_id?: string, order_id?: string}  $payload
     */
    public function deduct(array $payload): StockReservation
    {
        return DB::transaction(function () use ($payload): StockReservation {
            $reservation = $this->findActiveReservation($payload);
            $deductedItems = [];

            foreach ($reservation->items as $item) {
                $stockLevel = $this->lockStockLevel($item->warehouse_id, $item->sku);

                if ($stockLevel->reserved_quantity < $item->quantity) {
                    throw new InsufficientStockException('Reservation mismatch for SKU '.$item->sku.'.');
                }

                $stockLevel->quantity -= $item->quantity;
                $stockLevel->reserved_quantity -= $item->quantity;
                $stockLevel->save();

                $this->recordMovement(
                    warehouseId: $item->warehouse_id,
                    sku: $item->sku,
                    type: StockMovement::TYPE_DEDUCT,
                    quantityChange: -$item->quantity,
                    quantityAfter: $stockLevel->quantity,
                    referenceType: 'reservation',
                    referenceId: $reservation->id,
                );

                $this->maybeDispatchLowStockAlert($stockLevel);

                $deductedItems[] = [
                    'sku' => $item->sku,
                    'quantity' => $item->quantity,
                    'warehouse_id' => $item->warehouse_id,
                ];
            }

            $reservation->update(['status' => StockReservation::STATUS_DEDUCTED]);

            StockDeducted::dispatch(
                $reservation->order_id,
                $reservation->id,
                $deductedItems,
            );

            return $reservation->fresh('items');
        });
    }

    /**
     * @param  array{from_warehouse_id: string, to_warehouse_id: string, sku: string, quantity: int, notes?: string|null}  $payload
     */
    public function transfer(array $payload): StockTransfer
    {
        if ($payload['from_warehouse_id'] === $payload['to_warehouse_id']) {
            throw new \InvalidArgumentException('Source and destination warehouses must differ.');
        }

        return DB::transaction(function () use ($payload): StockTransfer {
            $source = $this->lockStockLevel($payload['from_warehouse_id'], $payload['sku']);
            $destination = $this->lockStockLevel($payload['to_warehouse_id'], $payload['sku']);

            if ($source->availableQuantity() < $payload['quantity']) {
                throw new InsufficientStockException('Insufficient stock for transfer.');
            }

            $source->quantity -= $payload['quantity'];
            $source->save();

            $destination->quantity += $payload['quantity'];
            $destination->save();

            $transfer = StockTransfer::query()->create([
                'from_warehouse_id' => $payload['from_warehouse_id'],
                'to_warehouse_id' => $payload['to_warehouse_id'],
                'sku' => $payload['sku'],
                'quantity' => $payload['quantity'],
                'status' => StockTransfer::STATUS_COMPLETED,
                'notes' => $payload['notes'] ?? null,
            ]);

            $this->recordMovement(
                warehouseId: $source->warehouse_id,
                sku: $payload['sku'],
                type: StockMovement::TYPE_TRANSFER_OUT,
                quantityChange: -$payload['quantity'],
                quantityAfter: $source->quantity,
                referenceType: 'transfer',
                referenceId: $transfer->id,
            );

            $this->recordMovement(
                warehouseId: $destination->warehouse_id,
                sku: $payload['sku'],
                type: StockMovement::TYPE_TRANSFER_IN,
                quantityChange: $payload['quantity'],
                quantityAfter: $destination->quantity,
                referenceType: 'transfer',
                referenceId: $transfer->id,
            );

            $this->maybeDispatchLowStockAlert($source);

            return $transfer;
        });
    }

    /**
     * @param  array{warehouse_id: string, sku: string, quantity_change: int, notes?: string|null, product_id?: string|null, variant_id?: string|null, created_by?: string|null}  $payload
     */
    public function adjust(array $payload): StockLevel
    {
        return DB::transaction(function () use ($payload): StockLevel {
            $stockLevel = $this->lockStockLevel($payload['warehouse_id'], $payload['sku']);

            if ($stockLevel->wasRecentlyCreated) {
                $stockLevel->product_id = $payload['product_id'] ?? null;
                $stockLevel->variant_id = $payload['variant_id'] ?? null;
            }

            $newQuantity = $stockLevel->quantity + $payload['quantity_change'];

            if ($newQuantity < $stockLevel->reserved_quantity) {
                throw new InsufficientStockException('Adjustment would reduce stock below reserved quantity.');
            }

            $stockLevel->quantity = $newQuantity;
            $stockLevel->save();

            $this->recordMovement(
                warehouseId: $stockLevel->warehouse_id,
                sku: $stockLevel->sku,
                type: StockMovement::TYPE_ADJUSTMENT,
                quantityChange: $payload['quantity_change'],
                quantityAfter: $stockLevel->quantity,
                referenceType: 'adjustment',
                referenceId: $stockLevel->id,
                notes: $payload['notes'] ?? null,
                createdBy: $payload['created_by'] ?? null,
            );

            if ($payload['quantity_change'] < 0) {
                $this->maybeDispatchLowStockAlert($stockLevel);
            }

            return $stockLevel->fresh('warehouse');
        });
    }

    /**
     * @return Collection<int, StockLevel>
     */
    public function stockBySku(string $sku): Collection
    {
        return StockLevel::query()
            ->with('warehouse')
            ->where('sku', $sku)
            ->get();
    }

    private function lockStockLevel(string $warehouseId, string $sku): StockLevel
    {
        $stockLevel = StockLevel::query()
            ->lockForUpdate()
            ->firstOrCreate(
                [
                    'warehouse_id' => $warehouseId,
                    'sku' => $sku,
                ],
                [
                    'quantity' => 0,
                    'reserved_quantity' => 0,
                ],
            );

        return $stockLevel;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function findActiveReservation(array $payload): StockReservation
    {
        $query = StockReservation::query()
            ->with('items')
            ->where('status', StockReservation::STATUS_ACTIVE);

        if ($reservationId = Arr::get($payload, 'reservation_id')) {
            $query->where('id', $reservationId);
        } elseif ($orderId = Arr::get($payload, 'order_id')) {
            $query->where('order_id', $orderId);
        } else {
            throw new NotFoundHttpException('Reservation identifier is required.');
        }

        return $query->firstOrFail();
    }

    private function recordMovement(
        string $warehouseId,
        string $sku,
        string $type,
        int $quantityChange,
        int $quantityAfter,
        ?string $referenceType = null,
        ?string $referenceId = null,
        ?string $notes = null,
        ?string $createdBy = null,
    ): void {
        StockMovement::query()->create([
            'warehouse_id' => $warehouseId,
            'sku' => $sku,
            'type' => $type,
            'quantity_change' => $quantityChange,
            'quantity_after' => $quantityAfter,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'notes' => $notes,
            'created_by' => $createdBy,
            'created_at' => now(),
        ]);
    }

    private function maybeDispatchLowStockAlert(StockLevel $stockLevel): void
    {
        $stockLevel->loadMissing('warehouse');

        $threshold = $stockLevel->low_stock_threshold
            ?? $stockLevel->warehouse?->low_stock_threshold
            ?? 10;

        if ($stockLevel->quantity > $threshold) {
            return;
        }

        LowStockAlert::dispatch(
            $stockLevel->sku,
            $stockLevel->warehouse_id,
            $stockLevel->quantity,
            $threshold,
            $stockLevel->product_id,
        );
    }
}
