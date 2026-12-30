<?php

namespace App\Services\Inventory;

use App\Models\InventoryFifoLayer;
use App\Models\InventoryTransaction;
use App\Models\InventoryTransactionItem;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class StockAdjustmentService
{
    public function __construct(
        protected FifoAllocator $fifoAllocator
    ) {}

    /**
     * Process one stock adjustment item.
     *
     * Must be called inside the transaction posting DB transaction.
     */
    public function adjust(InventoryTransactionItem $item): array
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException(
                'Stock adjustments must run inside a database transaction.'
            );
        }

        $item->loadMissing([
            'transaction.warehouse',
            'part',
        ]);

        $transaction = $item->transaction;
        $warehouse = $transaction?->warehouse;
        $part = $item->part;

        if (
            !$transaction ||
            $transaction->transaction_type !== InventoryTransaction::TYPE_ADJUSTMENT ||
            $transaction->status !== InventoryTransaction::STATUS_DRAFT
        ) {
            throw ValidationException::withMessages([
                'transaction' => 'This item does not belong to a draft adjustment transaction.',
            ]);
        }

        if (!$warehouse || $warehouse->trashed() || !$warehouse->is_active) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'The selected warehouse is not active.',
            ]);
        }

        if (!$part || !$part->is_active || !$part->is_stock_tracked) {
            throw ValidationException::withMessages([
                'part_id' => 'The selected part is not an active stock-tracked part.',
            ]);
        }

        $quantity = BigDecimal::of((string) $item->quantity);

        if ($quantity->compareTo(BigDecimal::of('0')) <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Adjustment quantity must be greater than zero.',
            ]);
        }

        if (blank($item->adjustment_reason)) {
            throw ValidationException::withMessages([
                'adjustment_reason' => 'Please provide a reason for the adjustment.',
            ]);
        }

        return match ($item->adjustment_direction) {
            InventoryTransactionItem::ADJUSTMENT_INCREASE =>
                $this->increaseStock($item, $transaction, $quantity),

            InventoryTransactionItem::ADJUSTMENT_DECREASE =>
                $this->decreaseStock($item, $warehouse->id),

            default => throw ValidationException::withMessages([
                'adjustment_direction' => 'Please select a valid adjustment direction.',
            ]),
        };
    }

    /**
     * Increase stock by creating a new FIFO layer.
     */
    protected function increaseStock(
        InventoryTransactionItem $item,
        InventoryTransaction $transaction,
        BigDecimal $quantity
    ): array {
        if ($item->unit_cost === null || (float) $item->unit_cost < 0) {
            throw ValidationException::withMessages([
                'unit_cost' => 'A valid unit cost is required for a stock increase.',
            ]);
        }

        $unitCost = BigDecimal::of((string) $item->unit_cost)
            ->toScale(2);

        $totalCost = $quantity
            ->multipliedBy($unitCost)
            ->toScale(2, \Brick\Math\RoundingMode::HalfUp);

        $layer = InventoryFifoLayer::create([
            'warehouse_id' => $transaction->warehouse_id,
            'part_id' => $item->part_id,
            'source_transaction_item_id' => $item->id,
            'source_fifo_layer_id' => null,
            'received_at' => $transaction->transaction_date,
            'original_quantity' => $quantity->toScale(3),
            'remaining_quantity' => $quantity->toScale(3),
            'unit_cost' => $unitCost,
        ]);

        $item->update([
            'unit_cost' => $unitCost,
            'total_cost' => $totalCost,
        ]);

        return [
            'direction' => InventoryTransactionItem::ADJUSTMENT_INCREASE,
            'quantity' => (string) $quantity->toScale(3),
            'unit_cost' => (string) $unitCost,
            'total_cost' => (string) $totalCost,
            'fifo_layer_id' => $layer->id,
        ];
    }

    /**
     * Decrease stock by consuming existing FIFO layers.
     */
    protected function decreaseStock(
        InventoryTransactionItem $item,
        int $warehouseId
    ): array {
        // The FIFO allocator calculates the actual cost from the layers.
        // Do not accept a manually entered cost for a stock decrease.
        $result = $this->fifoAllocator->allocate(
            $item,
            $warehouseId
        );

        return [
            'direction' => InventoryTransactionItem::ADJUSTMENT_DECREASE,
            'quantity' => $result['quantity'],
            'unit_cost' => $result['unit_cost'],
            'total_cost' => $result['total_cost'],
        ];
    }
}
