<?php

namespace App\Services\Inventory;

use App\Models\InventoryFifoLayer;
use App\Models\InventoryFifoReturnAllocation;
use App\Models\InventoryTransactionItem;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\InventoryTransaction;

class StockReturnService
{
    public function returnStock(
        InventoryTransactionItem $item
    ): array {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException(
                'Stock return must run inside a database transaction.'
            );
        }

        $item->loadMissing([
            'transaction.warehouse',
            'part',
        ]);

        $transaction = $item->transaction;
        $warehouse = $transaction?->warehouse;
        $part = $item->part;

        if (!$transaction || !$warehouse || !$part) {
            throw new \LogicException(
                'The return item has incomplete relationships.'
            );
        }

        if ($transaction->transaction_type !== 'return') {
            throw new \LogicException(
                'This transaction is not a stock return.'
            );
        }

        if ($transaction->status !== 'draft') {
            throw new \LogicException(
                'Only draft returns can be posted.'
            );
        }

        if ($warehouse->trashed() || !$warehouse->is_active) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'The return warehouse is inactive or deleted.',
            ]);
        }

        if (!$part->is_active || !$part->is_stock_tracked) {
            throw ValidationException::withMessages([
                'part_id' => 'This part cannot receive tracked stock.',
            ]);
        }

        $required = BigDecimal::of((string) $item->quantity)
            ->toScale(3, RoundingMode::Unnecessary);

        if ($required->compareTo(BigDecimal::zero()) <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Return quantity must be greater than zero.',
            ]);
        }

        if (!$item->related_transaction_item_id) {
            throw ValidationException::withMessages([
                'related_transaction_item_id' =>
                    'Select the original issue item for this return.',
            ]);
        }

        // First read the item to identify its parent transaction.
// This initial read is intentionally not a lock.
        $originalItemReference = InventoryTransactionItem::query()
            ->select(['id', 'inventory_transaction_id'])
            ->findOrFail($item->related_transaction_item_id);

        // Lock the original issue transaction first.
// This serializes returns against a concurrent issue reversal.
        $originalTransaction = InventoryTransaction::query()
            ->lockForUpdate()
            ->findOrFail($originalItemReference->inventory_transaction_id);

        // Then lock the original issue item.
        $originalItem = InventoryTransactionItem::query()
            ->lockForUpdate()
            ->findOrFail($item->related_transaction_item_id);

        $originalItem->setRelation('transaction', $originalTransaction);

        if (
            !$originalItem->transaction ||
            $originalItem->transaction->transaction_type !== InventoryTransaction::TYPE_ISSUE ||
            $originalItem->transaction->status !== InventoryTransaction::STATUS_POSTED ||
            $originalItem->transaction->reversedBy()->exists()
        ) {
            throw ValidationException::withMessages([
                'related_transaction_item_id' =>
                    'The original item must belong to a posted stock issue.',
            ]);
        }

        if ((int) $originalItem->part_id !== (int) $item->part_id) {
            throw ValidationException::withMessages([
                'part_id' =>
                    'The returned part must match the original issued part.',
            ]);
        }

        // For the initial implementation, returns must go back to
        // the warehouse from which the original issue was made.
        if (
            (int) $originalItem->transaction->warehouse_id !==
            (int) $transaction->warehouse_id
        ) {
            throw ValidationException::withMessages([
                'warehouse_id' =>
                    'Return the part to its original issue warehouse.',
            ]);
        }

        // Lock original FIFO allocations to coordinate multiple returns.
        $originalAllocations = $originalItem->fifoAllocations()
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($originalAllocations->isEmpty()) {
            throw new \LogicException(
                'The original issue has no FIFO allocation history.'
            );
        }

        $remainingToReturn = $required;
        $totalCost = BigDecimal::zero();

        foreach ($originalAllocations as $originalAllocation) {
            if ($remainingToReturn->isZero()) {
                break;
            }

            $alreadyReturned = InventoryFifoReturnAllocation::query()
                ->where('original_fifo_allocation_id', $originalAllocation->id)
                ->whereHas('returnTransactionItem.transaction', function ($query) {
                    $query
                        ->where('status', InventoryTransaction::STATUS_POSTED)
                        ->whereDoesntHave('reversedBy');
                })
                ->sum('quantity');

            $originalQuantity = BigDecimal::of(
                (string) $originalAllocation->quantity
            )->toScale(3, RoundingMode::Unnecessary);

            $returnedQuantity = BigDecimal::of(
                (string) $alreadyReturned
            )->toScale(3, RoundingMode::Unnecessary);

            $availableToReturn = $originalQuantity
                ->minus($returnedQuantity)
                ->toScale(3, RoundingMode::Unnecessary);

            if ($availableToReturn->compareTo(BigDecimal::zero()) <= 0) {
                continue;
            }

            $quantityToReturn =
                $remainingToReturn->compareTo($availableToReturn) <= 0
                ? $remainingToReturn
                : $availableToReturn;

            $unitCost = BigDecimal::of(
                (string) $originalAllocation->unit_cost
            )->toScale(2, RoundingMode::Unnecessary);

            $allocationCost = $quantityToReturn
                ->multipliedBy($unitCost)
                ->toScale(2, RoundingMode::HalfUp);

            // Preserve the original layer as the cost source.
            $originalLayer = $originalAllocation->fifoLayer;

            if (!$originalLayer) {
                throw new \LogicException(
                    'The original FIFO layer could not be found.'
                );
            }

            InventoryFifoReturnAllocation::create([
                'return_transaction_item_id' => $item->id,
                'original_fifo_allocation_id' => $originalAllocation->id,
                'quantity' => (string) $quantityToReturn,
                'unit_cost' => (string) $unitCost,
                'total_cost' => (string) $allocationCost,
            ]);

            // Returned stock becomes a new available layer.
            // Its source points back to the original FIFO layer.
            InventoryFifoLayer::create([
                'warehouse_id' => $transaction->warehouse_id,
                'part_id' => $item->part_id,
                'source_transaction_item_id' => $item->id,
                'source_fifo_layer_id' => $originalLayer->id,
                'received_at' => $transaction->transaction_date,
                'original_quantity' => (string) $quantityToReturn,
                'remaining_quantity' => (string) $quantityToReturn,
                'unit_cost' => (string) $unitCost,
            ]);

            $remainingToReturn = $remainingToReturn
                ->minus($quantityToReturn)
                ->toScale(3, RoundingMode::Unnecessary);

            $totalCost = $totalCost->plus($allocationCost);
        }

        if (!$remainingToReturn->isZero()) {
            throw ValidationException::withMessages([
                'quantity' => sprintf(
                    'Return quantity exceeds the outstanding issued quantity. Unreturned quantity available: %s.',
                    (string) $required->minus($remainingToReturn)
                ),
            ]);
        }

        $averageUnitCost = $totalCost
            ->dividedBy($required, 2, RoundingMode::HalfUp);

        $item->update([
            'unit_cost' => (string) $averageUnitCost,
            'total_cost' => (string) $totalCost,
        ]);

        return [
            'quantity' => (string) $required,
            'unit_cost' => (string) $averageUnitCost,
            'total_cost' => (string) $totalCost,
        ];
    }
}
