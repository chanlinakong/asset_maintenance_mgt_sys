<?php

namespace App\Services\Inventory;

use App\Models\InventoryFifoLayer;
use App\Models\InventoryTransaction;
use App\Models\InventoryTransactionItem;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use App\Models\Warehouse;

class StockTransferService
{
    public function __construct(
        protected FifoAllocator $fifoAllocator
    ) {
    }

    /**
     * Transfer one item between two warehouses.
     *
     * Must run inside the transaction posting DB transaction.
     */
    public function transfer(InventoryTransactionItem $item): array
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException(
                'Stock transfers must run inside a database transaction.'
            );
        }

        $item->loadMissing([
            'transaction',
            'part',
        ]);

        $transaction = $item->transaction;
        $part = $item->part;

        if (!$transaction) {
            throw ValidationException::withMessages([
                'transaction' => 'The inventory transaction could not be found.',
            ]);
        }

        // Lock both warehouses in a consistent order to reduce deadlock risk.
        $lockedWarehouses = Warehouse::query()
            ->whereIn('id', array_filter([
                $transaction->warehouse_id,
                $transaction->related_warehouse_id,
            ]))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $sourceWarehouse = $lockedWarehouses->get(
            $transaction->warehouse_id
        );

        $destinationWarehouse = $lockedWarehouses->get(
            $transaction->related_warehouse_id
        );

        if (
            !$transaction ||
            $transaction->transaction_type !== InventoryTransaction::TYPE_TRANSFER ||
            $transaction->status !== InventoryTransaction::STATUS_DRAFT
        ) {
            throw ValidationException::withMessages([
                'transaction' => 'This item does not belong to a draft transfer transaction.',
            ]);
        }

        if (!$sourceWarehouse || $sourceWarehouse->trashed() || !$sourceWarehouse->is_active) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'The source warehouse is not active.',
            ]);
        }

        if (
            !$destinationWarehouse ||
            $destinationWarehouse->trashed() ||
            !$destinationWarehouse->is_active
        ) {
            throw ValidationException::withMessages([
                'related_warehouse_id' => 'The destination warehouse is not active.',
            ]);
        }

        if ($sourceWarehouse->id === $destinationWarehouse->id) {
            throw ValidationException::withMessages([
                'related_warehouse_id' => 'Source and destination warehouses must be different.',
            ]);
        }

        if (!$part || !$part->is_active || !$part->is_stock_tracked) {
            throw ValidationException::withMessages([
                'part_id' => 'The selected part is not an active stock-tracked part.',
            ]);
        }

        $quantity = BigDecimal::of((string) $item->quantity);

        if ($quantity->compareTo(BigDecimal::zero()) <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Transfer quantity must be greater than zero.',
            ]);
        }

        // A transfer item must not already have posted FIFO effects.
        if (
            $item->fifoAllocations()->exists() ||
            $item->fifoLayers()->exists()
        ) {
            throw new LogicException(
                'FIFO records already exist for this transfer item.'
            );
        }

        // Consume FIFO stock from the source warehouse.
        $result = $this->fifoAllocator->allocate(
            $item,
            $sourceWarehouse->id
        );

        // Each allocation represents part of the source FIFO stock.
        $allocations = $item->fifoAllocations()
            ->with('fifoLayer')
            ->orderBy('id')
            ->get();

        $transferredQuantity = BigDecimal::zero();

        foreach ($allocations as $allocation) {
            $sourceLayer = $allocation->fifoLayer;

            if (!$sourceLayer) {
                throw new LogicException(
                    'The source FIFO layer for a transfer allocation could not be found.'
                );
            }

            $allocationQuantity = BigDecimal::of(
                (string) $allocation->quantity
            );

            $unitCost = BigDecimal::of(
                (string) $allocation->unit_cost
            );

            // Preserve each source allocation as a separate destination layer.
            InventoryFifoLayer::create([
                'warehouse_id' => $destinationWarehouse->id,
                'part_id' => $item->part_id,
                'source_transaction_item_id' => $item->id,
                'source_fifo_layer_id' => $sourceLayer->id,
                'received_at' => $transaction->transaction_date,
                'original_quantity' => $allocationQuantity,
                'remaining_quantity' => $allocationQuantity,
                'unit_cost' => $unitCost,
            ]);

            $transferredQuantity = $transferredQuantity->plus(
                $allocationQuantity
            );
        }

        if ($transferredQuantity->compareTo($quantity) !== 0) {
            throw new LogicException(
                'Transferred FIFO allocation quantity does not match the requested quantity.'
            );
        }

        // Store the transfer's weighted average cost for reporting.
        // Individual FIFO layer costs remain the authoritative cost details.
        $item->update([
            'unit_cost' => $result['unit_cost'],
            'total_cost' => $result['total_cost'],
        ]);

        return [
            'quantity' => $result['quantity'],
            'unit_cost' => $result['unit_cost'],
            'total_cost' => $result['total_cost'],
            'source_warehouse_id' => $sourceWarehouse->id,
            'destination_warehouse_id' => $destinationWarehouse->id,
            'destination_layers_created' => $allocations->count(),
        ];
    }
}
