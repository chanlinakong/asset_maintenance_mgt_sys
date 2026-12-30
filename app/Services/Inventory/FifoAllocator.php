<?php

namespace App\Services\Inventory;

use App\Models\InventoryFifoAllocation;
use App\Models\InventoryFifoLayer;
use App\Models\InventoryTransactionItem;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FifoAllocator
{
    /**
     * Consume FIFO layers for an inventory transaction item.
     *
     * The caller must execute this method inside a database transaction.
     *
     * @return array{
     *     quantity: string,
     *     total_cost: string,
     *     unit_cost: string
     * }
     */
    public function allocate(
        InventoryTransactionItem $item,
        int $warehouseId
    ): array {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException(
                'FIFO allocation must run inside a database transaction.'
            );
        }

        $item->loadMissing(['transaction', 'part']);

        $transaction = $item->transaction;
        $part = $item->part;

        if (!$transaction || !$part) {
            throw new \LogicException(
                'The transaction item must have a valid transaction and part.'
            );
        }

        if ($transaction->warehouse_id !== $warehouseId) {
            throw new \LogicException(
                'The requested warehouse does not match the transaction warehouse.'
            );
        }

        if ($transaction->status !== 'draft') {
            throw new \LogicException(
                'Only draft transactions can be posted.'
            );
        }

        if (!$part->is_stock_tracked) {
            throw ValidationException::withMessages([
                'part_id' => 'This part is not configured for stock tracking.',
            ]);
        }

        $required = BigDecimal::of((string) $item->quantity)
            ->toScale(3, RoundingMode::HalfUp);

        if ($required->compareTo(BigDecimal::zero()) <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Issue quantity must be greater than zero.',
            ]);
        }

        // Lock available layers to prevent concurrent issues from
        // consuming the same stock.
        $layers = InventoryFifoLayer::query()
            ->where('warehouse_id', $warehouseId)
            ->where('part_id', $item->part_id)
            ->where('remaining_quantity', '>', 0)
            ->orderBy('received_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $remainingToIssue = $required;
        $totalCost = BigDecimal::zero();

        foreach ($layers as $layer) {
            if ($remainingToIssue->isZero()) {
                break;
            }

            $available = BigDecimal::of(
                (string) $layer->remaining_quantity
            )->toScale(3, RoundingMode::Unnecessary);

            if ($available->isZero()) {
                continue;
            }

            $quantityToConsume = $remainingToIssue->compareTo($available) <= 0
                ? $remainingToIssue
                : $available;

            $unitCost = BigDecimal::of((string) $layer->unit_cost)
                ->toScale(2, RoundingMode::Unnecessary);

            $allocationCost = $quantityToConsume
                ->multipliedBy($unitCost)
                ->toScale(2, RoundingMode::Unnecessary);

            $newRemaining = $available
                ->minus($quantityToConsume)
                ->toScale(3, RoundingMode::Unnecessary);

            $layer->remaining_quantity = (string) $newRemaining;
            $layer->save();

            InventoryFifoAllocation::create([
                'inventory_transaction_item_id' => $item->id,
                'inventory_fifo_layer_id' => $layer->id,
                'quantity' => (string) $quantityToConsume,
                'unit_cost' => (string) $unitCost,
                'total_cost' => (string) $allocationCost,
            ]);

            $remainingToIssue = $remainingToIssue
                ->minus($quantityToConsume)
                ->toScale(3, RoundingMode::Unnecessary);

            $totalCost = $totalCost->plus($allocationCost);
        }

        if (!$remainingToIssue->isZero()) {
            throw ValidationException::withMessages([
                'quantity' => sprintf(
                    'Insufficient stock. Required: %s; available: %s.',
                    (string) $required,
                    (string) $required->minus($remainingToIssue)
                ),
            ]);
        }

        $averageUnitCost = $totalCost
            ->dividedBy($required, 2, RoundingMode::Unnecessary);

        return [
            'quantity' => (string) $required,
            'total_cost' => (string) $totalCost,
            'unit_cost' => (string) $averageUnitCost,
        ];
    }
}
