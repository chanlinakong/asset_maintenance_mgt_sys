<?php

namespace App\Services\Inventory;

use App\Models\InventoryTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class InventoryTransactionPostingService
{
    public function __construct(
        private readonly StockReceiptService $receiptService,
        private readonly StockIssueService $issueService,
        private readonly StockReturnService $returnService,
        protected StockAdjustmentService $adjustmentService,
        protected StockTransferService $transferService,
    ) {
    }

    public function post(
        int $transactionId,
        ?int $userId = null
    ): InventoryTransaction {
        return DB::transaction(function () use ($transactionId, $userId) {
            $transaction = InventoryTransaction::query()
                ->lockForUpdate()
                ->findOrFail($transactionId);

            if ($transaction->status !== InventoryTransaction::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft transactions can be posted.',
                ]);
            }

            $items = $transaction->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'A transaction must contain at least one item.',
                ]);
            }

            foreach ($items as $item) {
                if ($transaction->transaction_type === InventoryTransaction::TYPE_RECEIPT) {
                    if ($item->fifoLayers()->exists()) {
                        throw new LogicException(
                            'A FIFO layer already exists for this receipt item.'
                        );
                    }

                    $this->receiptService->receive($item);

                    continue;
                }

                if ($transaction->transaction_type === InventoryTransaction::TYPE_ISSUE) {
                    if ($item->fifoAllocations()->exists()) {
                        throw new LogicException(
                            'FIFO allocations already exist for this issue item.'
                        );
                    }

                    $this->issueService->issue($item);

                    continue;
                }

                if (
                    $transaction->transaction_type === InventoryTransaction::TYPE_RETURN
                ) {
                    if (
                        $item->returnAllocations()->exists() ||
                        $item->fifoLayers()->exists()
                    ) {
                        throw new LogicException(
                            'Return allocations already exist for this transaction item.'
                        );
                    }

                    $this->returnService->returnStock($item);

                    continue;
                }

                if ($transaction->transaction_type === InventoryTransaction::TYPE_ADJUSTMENT) {
                    if (
                        $item->fifoLayers()->exists() ||
                        $item->fifoAllocations()->exists()
                    ) {
                        throw new LogicException(
                            'FIFO records already exist for this adjustment item.'
                        );
                    }

                    $this->adjustmentService->adjust($item);

                    continue;
                }

                if ($transaction->transaction_type === InventoryTransaction::TYPE_TRANSFER) {
                    if (
                        $item->fifoAllocations()->exists() ||
                        $item->fifoLayers()->exists()
                    ) {
                        throw new LogicException(
                            'FIFO records already exist for this transfer item.'
                        );
                    }

                    $this->transferService->transfer($item);

                    continue;
                }

                throw ValidationException::withMessages([
                    'transaction_type' => sprintf(
                        'Posting for transaction type "%s" has not been implemented yet.',
                        $transaction->transaction_type
                    ),
                ]);
            }

            $transaction->update([
                'status' => InventoryTransaction::STATUS_POSTED,
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            return $transaction->fresh([
                'items.part',
                'items.fifoLayers',
                'items.fifoAllocations.fifoLayer',
                'warehouse',
                'relatedWarehouse',
            ]);
        });
    }
}
