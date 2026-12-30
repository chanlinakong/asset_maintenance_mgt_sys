<?php

namespace App\Services\Inventory;

use App\Models\InventoryFifoAllocation;
use App\Models\InventoryFifoLayer;
use App\Models\InventoryTransaction;
use App\Models\InventoryTransactionItem;
use App\Services\Inventory\InventoryTransactionNumberGenerator;
use App\Models\Warehouse;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class InventoryTransactionReversalService
{
    public function __construct(
        private InventoryTransactionNumberGenerator $numberGenerator,
    ) {
    }

    public function reverse(
        int $transactionId,
        int $userId,
        string $reason
    ): InventoryTransaction {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 255) {
            throw ValidationException::withMessages([
                'reason' => 'A reversal reason is required and must not exceed 255 characters.',
            ]);
        }
        return DB::transaction(function () use ($transactionId, $userId, $reason) {
            $original = InventoryTransaction::query()
                ->lockForUpdate()
                ->findOrFail($transactionId);

            if ($original->reversal_of_id !== null) {
                throw ValidationException::withMessages([
                    'transaction' => 'A reversal transaction cannot itself be reversed.',
                ]);
            }

            if ($original->status !== InventoryTransaction::STATUS_POSTED) {
                throw ValidationException::withMessages([
                    'transaction' => 'Only posted transactions can be reversed.',
                ]);
            }

            if ($original->reversedBy()->exists()) {
                throw ValidationException::withMessages([
                    'transaction' => 'This transaction has already been reversed.',
                ]);
            }

            $items = $original->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw new LogicException(
                    'A posted transaction must contain items.'
                );
            }

            $reversal = InventoryTransaction::create([
                'transaction_number' => $this->numberGenerator->next(),
                'transaction_type' => $original->transaction_type,
                'status' => InventoryTransaction::STATUS_POSTED,
                'warehouse_id' => $original->warehouse_id,
                'related_warehouse_id' => $original->related_warehouse_id,
                'transaction_date' => now(),
                'reference_number' => $original->transaction_number,
                'reversal_of_id' => $original->id,
                'reversal_reason' => $reason,
                'notes' => 'Reversal of ' . $original->transaction_number,
                'created_by' => $userId,
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            foreach ($items as $originalItem) {
                $reversalItem = InventoryTransactionItem::create([
                    'inventory_transaction_id' => $reversal->id,
                    'part_id' => $originalItem->part_id,
                    'reversal_of_item_id' => $originalItem->id,
                    'quantity' => $originalItem->quantity,
                    'unit_cost' => $originalItem->unit_cost,
                    'total_cost' => $originalItem->total_cost,
                    'notes' => 'Reversal of transaction item #' . $originalItem->id,
                ]);

                $this->reverseItem(
                    $original,
                    $originalItem,
                    $reversalItem
                );
            }

            return $reversal->fresh([
                'warehouse',
                'relatedWarehouse',
                'items.part',
                'items.reversalOfItem',
                'reversalOf',
                'createdBy',
                'postedBy',
            ]);
        }, 3);
    }

    private function reverseItem(
        InventoryTransaction $original,
        InventoryTransactionItem $originalItem,
        InventoryTransactionItem $reversalItem
    ): void {
        switch ($original->transaction_type) {
            case InventoryTransaction::TYPE_RECEIPT:
                $this->removeCreatedLayers($originalItem, $reversalItem);
                break;

            case InventoryTransaction::TYPE_ISSUE:
                $this->restoreAllocatedLayers(
                    $original,
                    $originalItem,
                    $reversalItem,
                    true
                );
                break;

            case InventoryTransaction::TYPE_RETURN:
                $this->removeCreatedLayers($originalItem, $reversalItem);
                break;

            case InventoryTransaction::TYPE_ADJUSTMENT:
                if ($originalItem->adjustment_direction === 'increase') {
                    $this->removeCreatedLayers(
                        $originalItem,
                        $reversalItem
                    );
                } elseif ($originalItem->adjustment_direction === 'decrease') {
                    $this->restoreAllocatedLayers(
                        $original,
                        $originalItem,
                        $reversalItem,
                        false
                    );
                } else {
                    throw new LogicException(
                        'The original adjustment direction is invalid.'
                    );
                }
                break;

            case InventoryTransaction::TYPE_TRANSFER:
                $this->reverseTransfer(
                    $original,
                    $originalItem,
                    $reversalItem
                );
                break;

            default:
                throw new LogicException(
                    'Unsupported transaction type for reversal.'
                );
        }
    }

    /**
     * Reverse receipt, return, and positive adjustment layers.
     * Each created layer must still be completely untouched.
     */
    private function removeCreatedLayers(
        InventoryTransactionItem $originalItem,
        InventoryTransactionItem $reversalItem
    ): void {
        $layers = $originalItem->fifoLayers()
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($layers->isEmpty()) {
            throw ValidationException::withMessages([
                'transaction' => 'The original transaction has no FIFO layers to reverse.',
            ]);
        }

        $this->assertQuantityMatches(
            $layers->pluck('original_quantity'),
            (string) $originalItem->quantity,
            'The original FIFO layer quantities do not match the transaction item quantity.'
        );

        foreach ($layers as $layer) {
            $this->consumeEntireLayer($reversalItem, $layer);
        }
    }

    /**
     * Reverse issue and negative adjustment allocations.
     * Restore the original quantities at their original FIFO costs.
     */
    private function restoreAllocatedLayers(
        InventoryTransaction $original,
        InventoryTransactionItem $originalItem,
        InventoryTransactionItem $reversalItem,
        bool $blockIfReturned
    ): void {
        if (
            $blockIfReturned &&
            $originalItem->fifoAllocations()
                ->whereHas(
                    'returnAllocations.returnTransactionItem.transaction',
                    function ($query) {
                        $query
                            ->where(
                                'status',
                                InventoryTransaction::STATUS_POSTED
                            )
                            ->whereDoesntHave('reversedBy');
                    }
                )
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'transaction' =>
                    'This issue has active return records. Reverse those return transactions first.',
            ]);
        }

        $allocations = $originalItem->fifoAllocations()
            ->with('fifoLayer')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($allocations->isEmpty()) {
            throw ValidationException::withMessages([
                'transaction' => 'The original transaction has no FIFO allocations to restore.',
            ]);
        }

        $this->assertQuantityMatches(
            $allocations->pluck('quantity'),
            (string) $originalItem->quantity,
            'The original FIFO allocation quantities do not match the transaction item quantity.'
        );

        foreach ($allocations as $allocation) {
            $this->createRestoredLayer(
                warehouseId: $original->warehouse_id,
                reversalItem: $reversalItem,
                sourceLayer: $allocation->fifoLayer,
                quantity: (string) $allocation->quantity,
                unitCost: (string) $allocation->unit_cost,
            );
        }
    }

    /**
     * Reverse a transfer by consuming its destination layers
     * and restoring the same quantities/costs to the source.
     */
    private function reverseTransfer(
        InventoryTransaction $original,
        InventoryTransactionItem $originalItem,
        InventoryTransactionItem $reversalItem
    ): void {
        if (!$original->related_warehouse_id) {
            throw new LogicException(
                'The original transfer has no destination warehouse.'
            );
        }

        $warehouseIds = [
            $original->warehouse_id,
            $original->related_warehouse_id,
        ];

        $lockedWarehouses = Warehouse::withTrashed()
            ->whereIn('id', $warehouseIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($lockedWarehouses->count() !== 2) {
            throw ValidationException::withMessages([
                'transaction' => 'The original transfer warehouses could not be found.',
            ]);
        }

        if (
            $lockedWarehouses->get($original->warehouse_id)->trashed() ||
            $lockedWarehouses->get($original->related_warehouse_id)->trashed()
        ) {
            throw ValidationException::withMessages([
                'transaction' => 'A warehouse involved in this transfer has been deleted. Restore it before reversing the transfer.',
            ]);
        }

        $destinationLayers = InventoryFifoLayer::query()
            ->where('source_transaction_item_id', $originalItem->id)
            ->where('warehouse_id', $original->related_warehouse_id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($destinationLayers->isEmpty()) {
            throw ValidationException::withMessages([
                'transaction' => 'No destination FIFO layers were found for this transfer.',
            ]);
        }

        $sourceAllocations = $originalItem->fifoAllocations()
            ->with('fifoLayer')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($sourceAllocations->isEmpty()) {
            throw ValidationException::withMessages([
                'transaction' => 'The original transfer has no source FIFO allocations.',
            ]);
        }

        $this->assertQuantityMatches(
            $sourceAllocations->pluck('quantity'),
            (string) $originalItem->quantity,
            'The source FIFO allocations do not match the transfer quantity.'
        );

        $this->assertQuantityMatches(
            $destinationLayers->pluck('original_quantity'),
            (string) $originalItem->quantity,
            'The destination FIFO layers do not match the transfer quantity.'
        );
        $sourceAllocationsByLayer = $sourceAllocations->keyBy(
            fn($allocation) => (string) $allocation->inventory_fifo_layer_id
        );
        foreach ($destinationLayers as $destinationLayer) {

            $matchingSourceAllocation = $sourceAllocationsByLayer->get(
                (string) $destinationLayer->source_fifo_layer_id
            );

            $sourceLayer = $matchingSourceAllocation?->fifoLayer;

            if (
                !$matchingSourceAllocation ||
                !$sourceLayer ||
                (int) $sourceLayer->warehouse_id !== (int) $original->warehouse_id ||
                (int) $sourceLayer->part_id !== (int) $originalItem->part_id ||
                (int) $destinationLayer->part_id !== (int) $originalItem->part_id ||
                $this->decimalCompare(
                    (string) $matchingSourceAllocation->quantity,
                    (string) $destinationLayer->original_quantity
                ) !== 0 ||
                $this->decimalCompare(
                    (string) $matchingSourceAllocation->unit_cost,
                    (string) $destinationLayer->unit_cost
                ) !== 0
            ) {
                throw ValidationException::withMessages([
                    'transaction' =>
                        'The destination FIFO layer does not correctly match its original source allocation.',
                ]);
            }
            $sourceAllocationsByLayer->forget(
                (string) $destinationLayer->source_fifo_layer_id
            );
            // The destination layer must still be completely untouched.
            $this->consumeEntireLayer(
                $reversalItem,
                $destinationLayer
            );

            $this->createRestoredLayer(
                warehouseId: $original->warehouse_id,
                reversalItem: $reversalItem,
                sourceLayer: $sourceLayer,
                quantity: (string) $destinationLayer->original_quantity,
                unitCost: (string) $matchingSourceAllocation->unit_cost,
            );
        }
        if ($sourceAllocationsByLayer->isNotEmpty()) {
            throw ValidationException::withMessages([
                'transaction' =>
                    'Some original source FIFO allocations have no matching destination layers.',
            ]);
        }
    }

    /**
     * Consume one exact FIFO layer, not a general FIFO allocation.
     * This is used when reversing stock that must not have been consumed.
     */
    private function consumeEntireLayer(
        InventoryTransactionItem $reversalItem,
        InventoryFifoLayer $layer
    ): void {
        $lockedLayer = InventoryFifoLayer::query()
            ->lockForUpdate()
            ->findOrFail($layer->id);

        if (
            $this->decimalCompare(
                $lockedLayer->remaining_quantity,
                $lockedLayer->original_quantity
            ) !== 0
        ) {
            throw ValidationException::withMessages([
                'transaction' => 'This transaction cannot be reversed because some of its stock has already been consumed or transferred.',
            ]);
        }

        $quantity = (string) $lockedLayer->original_quantity;
        $unitCost = (string) $lockedLayer->unit_cost;

        $totalCost = BigDecimal::of($quantity)
            ->multipliedBy(BigDecimal::of($unitCost))
            ->toScale(2, RoundingMode::HalfUp);

        InventoryFifoAllocation::create([
            'inventory_transaction_item_id' => $reversalItem->id,
            'inventory_fifo_layer_id' => $lockedLayer->id,
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'total_cost' => (string) $totalCost,
        ]);

        $lockedLayer->update([
            'remaining_quantity' => '0',
        ]);
    }

    /**
     * Create a new FIFO layer using the original source cost.
     */
    private function createRestoredLayer(
        int $warehouseId,
        InventoryTransactionItem $reversalItem,
        ?InventoryFifoLayer $sourceLayer,
        string $quantity,
        string $unitCost
    ): void {
        if (!$sourceLayer) {
            throw new LogicException(
                'The original FIFO source layer could not be found.'
            );
        }

        InventoryFifoLayer::create([
            'warehouse_id' => $warehouseId,
            'part_id' => $reversalItem->part_id,
            'source_transaction_item_id' => $reversalItem->id,
            'source_fifo_layer_id' => $sourceLayer->id,
            'received_at' => now(),
            'original_quantity' => $quantity,
            'remaining_quantity' => $quantity,
            'unit_cost' => $unitCost,
        ]);
    }

    private function decimalCompare(
        string|int|float $left,
        string|int|float $right
    ): int {
        return BigDecimal::of((string) $left)
            ->compareTo(BigDecimal::of((string) $right));
    }


    private function assertQuantityMatches(
        iterable $quantities,
        string|int|float $expected,
        string $message
    ): void {
        $total = BigDecimal::zero();

        foreach ($quantities as $quantity) {
            $total = $total->plus(
                BigDecimal::of((string) $quantity)
                    ->toScale(3, RoundingMode::Unnecessary)
            );
        }

        $expectedQuantity = BigDecimal::of((string) $expected)
            ->toScale(3, RoundingMode::Unnecessary);

        if ($total->compareTo($expectedQuantity) !== 0) {
            throw ValidationException::withMessages([
                'transaction' => $message,
            ]);
        }
    }

}
