<?php

namespace App\Services;

use App\Models\AfterInspection;
use App\Models\User;
use App\Services\Inventory\InventoryTransactionDraftService;
use App\Services\Inventory\InventoryTransactionPostingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AfterInspectionInventoryPostingService
{
    public function __construct(
        private InventoryTransactionDraftService $draftService,
        private InventoryTransactionPostingService $postingService,
    ) {
    }

    public function post(
        AfterInspection $afterInspection,
        User $user
    ): AfterInspection {
        return DB::transaction(function () use ($afterInspection, $user) {

            // Lock the parent record to prevent concurrent posting.
            $record = AfterInspection::query()
                ->lockForUpdate()
                ->findOrFail($afterInspection->id);

            if (!$this->isAdmin($user)) {
                throw new AuthorizationException(
                    'Only administrators can post After Inspection inventory.'
                );
            }

            if (!$record->isApproved()) {
                throw ValidationException::withMessages([
                    'status' => 'Only approved After Inspections can be posted.',
                ]);
            }

            if ($record->inventory_posted_at !== null) {
                throw ValidationException::withMessages([
                    'inventory' => 'Inventory has already been posted for this After Inspection.',
                ]);
            }

            $record->load([
                'results.parts.part',
                'results.parts.warehouse',
            ]);

            // Customer-owned parts are deliberately excluded.
            $companyParts = $record->results
                ->flatMap(fn ($result) => $result->parts)
                ->where('is_customer_part', false)
                ->values();

            // No company-owned parts is a valid posting outcome.
            if ($companyParts->isEmpty()) {
                $record->update([
                    'inventory_posted_at' => now(),
                ]);

                return $record->fresh('inventoryTransactions');
            }

            // Validate all rows before creating any issue transaction.
            foreach ($companyParts as $partRow) {
                if (
                    !$partRow->part_id
                    || !$partRow->warehouse_id
                    || !$partRow->part
                    || !$partRow->warehouse
                ) {
                    throw ValidationException::withMessages([
                        'inventory' => 'A company spare-part row has missing part or warehouse information.',
                    ]);
                }

                if (
                    !$partRow->part->is_active
                    || !$partRow->part->is_stock_tracked
                ) {
                    throw ValidationException::withMessages([
                        'inventory' => "Part {$partRow->part_name_snapshot} is inactive or is not stock-tracked.",
                    ]);
                }

                if (!$partRow->warehouse->is_active) {
                    throw ValidationException::withMessages([
                        'inventory' => "Warehouse {$partRow->warehouse_name_snapshot} is inactive.",
                    ]);
                }

                if ((float) $partRow->quantity <= 0) {
                    throw ValidationException::withMessages([
                        'inventory' => 'Every company spare-part quantity must be greater than zero.',
                    ]);
                }
            }

            // The transaction header has one warehouse_id.
            // Therefore, create one issue transaction per warehouse.
            $partsByWarehouse = $companyParts->groupBy('warehouse_id');

            foreach ($partsByWarehouse as $warehouseId => $warehouseParts) {

                $items = $warehouseParts->map(function ($partRow) {
                    return [
                        'part_id' => $partRow->part_id,
                        'quantity' => $partRow->quantity,
                        'notes' => 'After Inspection checklist item: '
                            . $partRow->result->item_name_snapshot,
                    ];
                })->values()->all();

                // Create an Issue draft through the existing inventory service.
                $transaction = $this->draftService->create([
                    'transaction_type' => 'issue',
                    'warehouse_id' => (int) $warehouseId,
                    'transaction_date' => $record->performed_at->format('Y-m-d'),
                    'reference_number' => $record->after_inspection_no,
                    'notes' => 'Spare parts used during After Inspection '
                        . $record->after_inspection_no,
                    'items' => $items,
                ], $user->id);

                // Link the inventory transaction to its source record.
                $transaction->forceFill([
                    'after_inspection_id' => $record->id,
                ])->save();

                // Use the existing FIFO posting service.
                $this->postingService->post(
                    $transaction->id,
                    $user->id
                );
            }

            // This is updated only after every warehouse issue succeeds.
            $record->update([
                'inventory_posted_at' => now(),
            ]);

            return $record->fresh([
                'vehicle',
                'crane',
                'performer',
                'reviewer',
                'results.parts',
                'inventoryTransactions',
            ]);
        });
    }

    private function isAdmin(User $user): bool
    {
        return $user->role?->value === 'admin';
    }
}