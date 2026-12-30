<?php

namespace App\Services\Inventory;

use App\Models\InventoryFifoLayer;
use App\Models\InventoryTransactionItem;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockReceiptService
{
    public function receive(InventoryTransactionItem $item): InventoryFifoLayer
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException(
                'Stock receipt must run inside a database transaction.'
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
                'The receipt item has incomplete relationships.'
            );
        }

        if ($transaction->transaction_type !== 'receipt') {
            throw new \LogicException(
                'This transaction is not a stock receipt.'
            );
        }

        if ($transaction->status !== 'draft') {
            throw new \LogicException(
                'Only draft receipts can be posted.'
            );
        }

        if ($warehouse->trashed() || !$warehouse->is_active) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'This warehouse is inactive or deleted.',
            ]);
        }

        if (!$part->is_active || !$part->is_stock_tracked) {
            throw ValidationException::withMessages([
                'part_id' => 'This part cannot receive tracked stock.',
            ]);
        }

        if ($item->unit_cost === null) {
            throw ValidationException::withMessages([
                'unit_cost' => 'Unit cost is required for a stock receipt.',
            ]);
        }

        $rawQuantity = BigDecimal::of((string) $item->quantity);
        $rawUnitCost = BigDecimal::of((string) $item->unit_cost);

        // Reject quantities with more than 3 decimal places.
        if ($rawQuantity->compareTo($rawQuantity->toScale(3, RoundingMode::Floor)) !== 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity cannot have more than 3 decimal places.',
            ]);
        }

        // Reject costs with more than 2 decimal places.
        if ($rawUnitCost->compareTo($rawUnitCost->toScale(2, RoundingMode::Floor)) !== 0) {
            throw ValidationException::withMessages([
                'unit_cost' => 'Unit cost cannot have more than 2 decimal places.',
            ]);
        }

        $quantity = $rawQuantity->toScale(3, RoundingMode::Floor);
        $unitCost = $rawUnitCost->toScale(2, RoundingMode::Floor);
        if ($quantity->compareTo(BigDecimal::zero()) <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Receipt quantity must be greater than zero.',
            ]);
        }

        if ($unitCost->compareTo(BigDecimal::zero()) < 0) {
            throw ValidationException::withMessages([
                'unit_cost' => 'Unit cost cannot be negative.',
            ]);
        }

        $totalCost = $quantity
            ->multipliedBy($unitCost)
            ->plus('0.005')
            ->toScale(2, RoundingMode::Floor);

        $layer = InventoryFifoLayer::create([
            'warehouse_id' => $transaction->warehouse_id,
            'part_id' => $item->part_id,
            'source_transaction_item_id' => $item->id,
            'source_fifo_layer_id' => null,
            'received_at' => $transaction->transaction_date,
            'original_quantity' => (string) $quantity,
            'remaining_quantity' => (string) $quantity,
            'unit_cost' => (string) $unitCost,
        ]);

        $item->update([
            'unit_cost' => (string) $unitCost,
            'total_cost' => (string) $totalCost,
        ]);

        return $layer;
    }
}
