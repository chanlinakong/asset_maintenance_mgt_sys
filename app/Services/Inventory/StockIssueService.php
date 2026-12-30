<?php

namespace App\Services\Inventory;

use App\Models\InventoryTransactionItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockIssueService
{
    public function __construct(
        private readonly FifoAllocator $fifoAllocator
    ) {}

    public function issue(InventoryTransactionItem $item): array
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException(
                'Stock issue must run inside a database transaction.'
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
                'The issue item has incomplete relationships.'
            );
        }

        if ($transaction->transaction_type !== 'issue') {
            throw new \LogicException(
                'This transaction is not a stock issue.'
            );
        }

        if ($transaction->status !== 'draft') {
            throw new \LogicException(
                'Only draft issues can be posted.'
            );
        }

        if ($warehouse->trashed() || !$warehouse->is_active) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'This warehouse is inactive or deleted.',
            ]);
        }

        if (!$part->is_active || !$part->is_stock_tracked) {
            throw ValidationException::withMessages([
                'part_id' => 'This part cannot be issued from inventory.',
            ]);
        }

        // The allocator creates FIFO allocation records and decreases
        // the remaining quantities of the consumed layers.
        $cost = $this->fifoAllocator->allocate(
            $item,
            (int) $transaction->warehouse_id
        );

        $item->update([
            'unit_cost' => $cost['unit_cost'],
            'total_cost' => $cost['total_cost'],
        ]);

        return $cost;
    }
}
