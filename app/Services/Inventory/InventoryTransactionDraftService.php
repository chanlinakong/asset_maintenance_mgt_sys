<?php

namespace App\Services\Inventory;

use App\Models\InventoryTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class InventoryTransactionDraftService
{
    public function __construct(
        protected InventoryTransactionNumberGenerator $numberGenerator
    ) {
    }

    /**
     * Create a transaction and all its draft items.
     */
    public function create(array $data, int $userId): InventoryTransaction
    {
        return DB::transaction(function () use ($data, $userId) {
            $transaction = InventoryTransaction::create([
                'transaction_number' => $this->numberGenerator->next(),
                'transaction_type' => $data['transaction_type'],
                'status' => InventoryTransaction::STATUS_DRAFT,
                'warehouse_id' => $data['warehouse_id'],
                'related_warehouse_id' => $data['related_warehouse_id'] ?? null,
                'transaction_date' => $data['transaction_date'],
                'reference_number' => $data['reference_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
                'maintenance_visit_id' => $data['maintenance_visit_id'] ?? null,
            ]);

            foreach ($data['items'] as $itemData) {
                $transaction->items()->create(
                    $this->prepareItemData(
                        $transaction->transaction_type,
                        $itemData
                    )
                );
            }

            return $transaction->load('items.part');
        });
    }

    /**
     * Update a draft transaction and replace its items.
     */
    public function update(
        int $transactionId,
        array $data
    ): InventoryTransaction {
        return DB::transaction(function () use ($transactionId, $data) {
            $transaction = InventoryTransaction::query()
                ->lockForUpdate()
                ->findOrFail($transactionId);

            if ($transaction->status !== InventoryTransaction::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'transaction' => 'Only draft transactions can be edited.',
                ]);
            }

            // if (
            //     $transaction->transaction_type !== $data['transaction_type']
            // ) {
            //     throw ValidationException::withMessages([
            //         'transaction_type' => 'The transaction type cannot be changed after creation.',
            //     ]);
            // }

            $existingItems = $transaction->items()
                ->lockForUpdate()
                ->get();

            // Do not delete an item referenced by another transaction item.
            foreach ($existingItems as $existingItem) {
                if ($existingItem->relatedItems()->exists()) {
                    throw ValidationException::withMessages([
                        'items' => 'A transaction item is referenced by another transaction and cannot be replaced.',
                    ]);
                }

                if (
                    $existingItem->fifoLayers()->exists() ||
                    $existingItem->fifoAllocations()->exists() ||
                    $existingItem->returnAllocations()->exists()
                ) {
                    throw new LogicException(
                        'A draft transaction unexpectedly has posted FIFO records.'
                    );
                }
            }

            $transaction->update([
                'warehouse_id' => $data['warehouse_id'],
                'related_warehouse_id' => $data['related_warehouse_id'] ?? null,
                'transaction_date' => $data['transaction_date'],
                'reference_number' => $data['reference_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'maintenance_visit_id' => $data['maintenance_visit_id']
                    ?? $transaction->maintenance_visit_id,
            ]);

            // Safe because this transaction is still a draft and
            // none of its items are referenced or have FIFO effects.
            $transaction->items()->delete();

            foreach ($data['items'] as $itemData) {
                $transaction->items()->create(
                    $this->prepareItemData(
                        $transaction->transaction_type,
                        $itemData
                    )
                );
            }

            return $transaction->fresh('items.part');
        });
    }

    /**
     * Cancel a draft transaction.
     */
    public function cancel(int $transactionId): InventoryTransaction
    {
        return DB::transaction(function () use ($transactionId) {
            $transaction = InventoryTransaction::query()
                ->lockForUpdate()
                ->findOrFail($transactionId);

            if ($transaction->status !== InventoryTransaction::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'transaction' => 'Only draft transactions can be cancelled.',
                ]);
            }

            $transaction->update([
                'status' => InventoryTransaction::STATUS_CANCELLED,
            ]);

            return $transaction->fresh('items.part');
        });
    }

    /**
     * Whitelist fields that are allowed to be stored on an item.
     */
    protected function prepareItemData(
        string $transactionType,
        array $itemData
    ): array {
        $data = [
            'part_id' => $itemData['part_id'],
            'quantity' => $itemData['quantity'],
            'notes' => $itemData['notes'] ?? null,
            'maintenance_part_id' => $itemData['maintenance_part_id'] ?? null,
        ];

        if (
            in_array($transactionType, [
                InventoryTransaction::TYPE_RECEIPT,
                InventoryTransaction::TYPE_ADJUSTMENT,
            ], true)
        ) {
            $data['unit_cost'] = $itemData['unit_cost'] ?? null;
        }

        if ($transactionType === InventoryTransaction::TYPE_RETURN) {
            $data['related_transaction_item_id'] =
                $itemData['related_transaction_item_id'];
        }

        if ($transactionType === InventoryTransaction::TYPE_ADJUSTMENT) {
            $data['adjustment_direction'] =
                $itemData['adjustment_direction'];

            $data['adjustment_reason'] =
                $itemData['adjustment_reason'];
        }

        return $data;
    }
}

