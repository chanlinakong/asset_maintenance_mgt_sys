<?php

namespace App\Services\Inventory;

use App\Enums\MaintenanceStatus;
use App\Models\InventoryTransaction;
use App\Models\MaintenancePart;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceVisit;
use App\Models\Part;
use App\Models\Warehouse;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class MaintenanceVisitIssuePostingService
{
    public function __construct(
        private readonly InventoryTransactionPostingService $postingService
    ) {}

    public function post(
        int $visitId,
        int $transactionId,
        int $userId
    ): InventoryTransaction {
        return DB::transaction(function () use (
            $visitId,
            $transactionId,
            $userId
        ) {
            $visit = MaintenanceVisit::query()
                ->lockForUpdate()
                ->findOrFail($visitId);

            $maintenance = MaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($visit->maintenance_record_id);

            if ($maintenance->status !== MaintenanceStatus::InProgress) {
                throw ValidationException::withMessages([
                    'maintenance' => 'Maintenance must be In Progress.',
                ]);
            }

            if ($visit->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'visit' => 'Only an active visit can issue spare parts.',
                ]);
            }

            $transaction = InventoryTransaction::query()
                ->whereKey($transactionId)
                ->where('maintenance_visit_id', $visit->id)
                ->where(
                    'transaction_type',
                    InventoryTransaction::TYPE_ISSUE
                )
                ->lockForUpdate()
                ->firstOrFail();

            if ($transaction->status !== InventoryTransaction::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'transaction' => 'Only a draft issue transaction can be posted.',
                ]);
            }

            // The selected warehouse must still be active.
            $warehouse = Warehouse::query()
                ->whereKey($transaction->warehouse_id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$warehouse) {
                throw ValidationException::withMessages([
                    'warehouse' => 'The warehouse assigned to this draft is no longer active.',
                ]);
            }

            $items = $transaction->items()
                ->with('maintenancePart')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'The issue transaction has no items.',
                ]);
            }

            $maintenancePartIds = [];

            foreach ($items as $item) {
                if (!$item->maintenance_part_id || !$item->maintenancePart) {
                    throw ValidationException::withMessages([
                        'items' => 'Every item in this maintenance issue must reference a maintenance part.',
                    ]);
                }

                $maintenancePart = MaintenancePart::query()
                    ->whereKey($item->maintenance_part_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Verify that the maintenance part belongs to this visit.
                $belongsToVisit = $maintenancePart->repairWork()
                    ->where('maintenance_visit_id', $visit->id)
                    ->exists();

                if (!$belongsToVisit) {
                    throw ValidationException::withMessages([
                        'items' => 'A maintenance part does not belong to this visit.',
                    ]);
                }

                // Customer-supplied parts must never enter company inventory.
                if ($maintenancePart->source !== 'company') {
                    throw ValidationException::withMessages([
                        'items' => 'Customer-supplied parts cannot be issued from company inventory.',
                    ]);
                }

                // The part must be assigned to this transaction's warehouse.
                if (
                    $maintenancePart->warehouse_id === null ||
                    (int) $maintenancePart->warehouse_id !== (int) $transaction->warehouse_id
                ) {
                    throw ValidationException::withMessages([
                        'items' => "Maintenance part #{$maintenancePart->id} is assigned to a different warehouse.",
                    ]);
                }

                if ($maintenancePart->part_id === null) {
                    throw ValidationException::withMessages([
                        'items' => 'A company-owned maintenance part must reference a catalogue part.',
                    ]);
                }

                if ($maintenancePart->inventory_transaction_item_id !== null) {
                    throw ValidationException::withMessages([
                        'items' => "Maintenance part #{$maintenancePart->id} has already been issued.",
                    ]);
                }

                // Recheck the catalogue part before posting.
                $part = Part::query()
                    ->whereKey($maintenancePart->part_id)
                    ->lockForUpdate()
                    ->first();

                if (
                    !$part ||
                    !$part->is_active ||
                    !$part->is_stock_tracked
                ) {
                    throw ValidationException::withMessages([
                        'items' => "Part {$maintenancePart->part_name} is inactive or no longer inventory-tracked.",
                    ]);
                }

                if ((int) $item->part_id !== (int) $maintenancePart->part_id) {
                    throw ValidationException::withMessages([
                        'items' => 'The inventory item does not match its maintenance part.',
                    ]);
                }

                if (
                    !BigDecimal::of((string) $item->quantity)
                        ->isEqualTo(
                            BigDecimal::of((string) $maintenancePart->quantity)
                        )
                ) {
                    throw ValidationException::withMessages([
                        'items' => "The quantity for maintenance part #{$maintenancePart->id} has changed. Refresh the draft before posting.",
                    ]);
                }

                // One maintenance part may appear only once in this draft.
                if (isset($maintenancePartIds[$maintenancePart->id])) {
                    throw ValidationException::withMessages([
                        'items' => "Maintenance part #{$maintenancePart->id} appears more than once in this issue draft.",
                    ]);
                }

                $maintenancePartIds[$maintenancePart->id] = true;
            }

            // Existing inventory posting service performs FIFO allocation.
            $posted = $this->postingService->post(
                $transaction->id,
                $userId
            );

            // Match posted items by maintenance_part_id, never by collection order.
            $postedItems = $posted->items()
                ->orderBy('id')
                ->get();

            if ($postedItems->count() !== count($maintenancePartIds)) {
                throw new LogicException(
                    'Posted inventory item count does not match maintenance parts.'
                );
            }

            $matchedPartIds = [];

            foreach ($postedItems as $item) {
                if (!$item->maintenance_part_id) {
                    throw new LogicException(
                        'A posted maintenance inventory item has no maintenance_part_id.'
                    );
                }

                $maintenancePart = MaintenancePart::query()
                    ->whereKey($item->maintenance_part_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!isset($maintenancePartIds[$maintenancePart->id])) {
                    throw new LogicException(
                        'A posted inventory item references an unexpected maintenance part.'
                    );
                }

                if (isset($matchedPartIds[$maintenancePart->id])) {
                    throw new LogicException(
                        'A maintenance part was matched to more than one posted inventory item.'
                    );
                }

                if (
                    $item->unit_cost === null ||
                    $item->total_cost === null
                ) {
                    throw new LogicException(
                        'FIFO posting did not return actual inventory costs.'
                    );
                }

                if ($maintenancePart->inventory_transaction_item_id !== null) {
                    throw ValidationException::withMessages([
                        'items' => "Maintenance part #{$maintenancePart->id} has already been issued.",
                    ]);
                }

                $maintenancePart->update([
                    'unit_cost' => $item->unit_cost,
                    'total_cost' => $item->total_cost,
                    'inventory_transaction_item_id' => $item->id,
                ]);

                $matchedPartIds[$maintenancePart->id] = true;
            }

            if (count($matchedPartIds) !== count($maintenancePartIds)) {
                throw new LogicException(
                    'Some maintenance parts were not linked to their posted inventory items.'
                );
            }

            $this->refreshMaintenanceCosts($maintenance->id);

            return $posted->load('items.part');
        });
    }

    private function refreshMaintenanceCosts(int $maintenanceId): void
    {
        $maintenance = MaintenanceRecord::query()
            ->lockForUpdate()
            ->findOrFail($maintenanceId);

        $partsCost = BigDecimal::of(
            (string) (
                MaintenancePart::query()
                    ->where('maintenance_record_id', $maintenanceId)
                    ->sum('total_cost') ?? 0
            )
        )->toScale(2, RoundingMode::HalfUp);

        $laborCost = BigDecimal::of(
            (string) ($maintenance->labor_cost ?? 0)
        );

        $otherCost = BigDecimal::of(
            (string) ($maintenance->other_cost ?? 0)
        );

        $totalCost = $partsCost
            ->plus($laborCost)
            ->plus($otherCost)
            ->toScale(2, RoundingMode::HalfUp);

        $maintenance->update([
            'parts_cost' => $partsCost->__toString(),
            'cost' => $totalCost->__toString(),
        ]);
    }
}
