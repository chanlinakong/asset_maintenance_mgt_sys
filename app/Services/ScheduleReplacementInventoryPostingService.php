<?php

namespace App\Services;

use App\Models\InventoryTransaction;
use App\Models\ScheduleReplacement;
use App\Services\Inventory\InventoryTransactionDraftService;
use App\Services\Inventory\InventoryTransactionPostingService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleReplacementInventoryPostingService
{
    public function __construct(
        private InventoryTransactionDraftService $draftService,
        private InventoryTransactionPostingService $postingService,
    ) {}

    /*
    | Post Inventory
    */

    public function post(
        ScheduleReplacement $replacement,
        User $user
    ): ScheduleReplacement {
        return DB::transaction(function () use ($replacement, $user) {

            $record = ScheduleReplacement::query()
                ->lockForUpdate()
                ->findOrFail($replacement->id);

            if (!$this->isAdmin($user)) {
                abort(403, 'Only administrators can post Schedule Replacement inventory.');
            }

            if ($record->status !== ScheduleReplacement::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'status' => 'Only approved Schedule Replacements can post inventory.',
                ]);
            }

            if ($record->inventory_posted_at !== null) {
                throw ValidationException::withMessages([
                    'inventory' => 'Inventory has already been posted for this Schedule Replacement.',
                ]);
            }

            $parts = $record->results()
                ->with('parts')
                ->get()
                ->flatMap(fn ($result) => $result->parts)
                ->reject(fn ($part) => $part->is_customer_part)
                ->values();

            if ($parts->isEmpty()) {
                throw ValidationException::withMessages([
                    'inventory' => 'There are no company-supplied parts to post.',
                ]);
            }

            // Validate and group company parts by warehouse.
            $groupedParts = $parts->groupBy('warehouse_id');

            foreach ($groupedParts as $warehouseId => $warehouseParts) {

                if (!$warehouseId) {
                    throw ValidationException::withMessages([
                        'inventory' => 'A company part is missing its warehouse.',
                    ]);
                }

                $items = [];

                foreach ($warehouseParts as $partRow) {

                    $part = $partRow->part;
                    $warehouse = $partRow->warehouse;

                    if (!$part || !$warehouse) {
                        throw ValidationException::withMessages([
                            'inventory' => 'A selected part or warehouse no longer exists.',
                        ]);
                    }

                    if (!$part->is_active || !$warehouse->is_active) {
                        throw ValidationException::withMessages([
                            'inventory' => 'An associated part or warehouse is inactive.',
                        ]);
                    }

                    if (!$part->is_stock_tracked) {
                        throw ValidationException::withMessages([
                            'inventory' => "Part {$part->name} is not stock-tracked.",
                        ]);
                    }

                    if (
                        !is_numeric($partRow->quantity)
                        || (float) $partRow->quantity <= 0
                    ) {
                        throw ValidationException::withMessages([
                            'inventory' => 'Company part quantities must be greater than zero.',
                        ]);
                    }

                    $items[] = [
                        'part_id' => $part->id,
                        'quantity' => $partRow->quantity,
                        'notes' => 'Schedule Replacement: ' .
                            $record->schedule_replacement_no,
                    ];
                }

                // Create one issue transaction per warehouse.
                $transaction = $this->draftService->create([
                    'transaction_type' => InventoryTransaction::TYPE_ISSUE,
                    'transaction_date' => $record->performed_at->toDateString(),
                    'warehouse_id' => $warehouseId,
                    'schedule_replacement_id' => $record->id,
                    'reference_number' => $record->schedule_replacement_no,
                    'notes' => 'Schedule Replacement ' .
                        $record->schedule_replacement_no,
                    'items' => $items,
                ], $user->id);

                // Existing FIFO posting implementation.
                $this->postingService->post(
                    $transaction->id,
                    $user->id
                );
            }

            // Mark complete only after all warehouse transactions succeed.
            $record->update([
                'inventory_posted_at' => now(),
            ]);

            return $record->fresh([
                'vehicle',
                'crane',
                'performedBy',
                'reviewedBy',
                'results.parts',
                'inventoryTransactions.items',
            ]);
        });
    }

    private function isAdmin(User $user): bool
    {
        return $user->role?->value === 'admin';
    }
}
