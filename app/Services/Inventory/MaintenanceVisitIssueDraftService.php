<?php

namespace App\Services\Inventory;

use App\Enums\MaintenanceStatus;
use App\Models\InventoryTransaction;
use App\Models\MaintenancePart;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceVisit;
use App\Models\Warehouse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaintenanceVisitIssueDraftService
{
    public function __construct(
        private readonly InventoryTransactionDraftService $draftService
    ) {}

    /**
     * Prepare or synchronize one issue draft per warehouse
     * for all unissued company-owned parts in a visit.
     *
     * Customer-supplied parts are excluded.
     * This operation never deducts stock.
     *
     * @return Collection<int, InventoryTransaction>
     */
    public function prepare(
        int $visitId,
        int $userId
    ): Collection {
        return DB::transaction(function () use ($visitId, $userId) {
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
                    'visit' => 'Only an active visit can prepare inventory issues.',
                ]);
            }

            /*
            | Get all pending company-owned parts for this visit
            */

            $parts = MaintenancePart::query()
                ->where('source', 'company')
                ->whereNull('inventory_transaction_item_id')
                ->whereHas('repairWork', function ($query) use ($visit) {
                    $query->where('maintenance_visit_id', $visit->id);
                })
                ->with('part')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            /*
            | Validate warehouse and catalogue assignment
            */

            foreach ($parts as $maintenancePart) {
                if (!$maintenancePart->warehouse_id) {
                    throw ValidationException::withMessages([
                        'warehouse_id' => [
                            "The company-owned part '{$maintenancePart->part_name}' has no warehouse assigned. Assign a warehouse before preparing inventory issues.",
                        ],
                    ]);
                }

                if (!$maintenancePart->part_id) {
                    throw ValidationException::withMessages([
                        'part_id' => [
                            "The company-owned part '{$maintenancePart->part_name}' has no catalogue part assigned.",
                        ],
                    ]);
                }

                if ((float) $maintenancePart->quantity <= 0) {
                    throw ValidationException::withMessages([
                        'quantity' => [
                            "The quantity for '{$maintenancePart->part_name}' must be greater than zero.",
                        ],
                    ]);
                }
            }

            /*
            | Group pending parts by warehouse
            */

            $partsByWarehouse = $parts->groupBy(
                fn (MaintenancePart $part) => (int) $part->warehouse_id
            );

            $warehouseIds = $partsByWarehouse->keys()
                ->map(fn ($id) => (int) $id)
                ->values();

            $warehouses = $warehouseIds->isEmpty()
                ? collect()
                : Warehouse::query()
                    ->whereIn('id', $warehouseIds)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

            foreach ($warehouseIds as $warehouseId) {
                if (!$warehouses->has($warehouseId)) {
                    throw ValidationException::withMessages([
                        'warehouse_id' => [
                            "Warehouse #{$warehouseId} is inactive or no longer exists. Assign the parts to an active warehouse.",
                        ],
                    ]);
                }
            }

            /*
            | Find existing draft transactions for this visit
            |
            | There should be at most one active draft per warehouse.
            |
            */

            $existingDrafts = InventoryTransaction::query()
                ->where('maintenance_visit_id', $visit->id)
                ->where(
                    'transaction_type',
                    InventoryTransaction::TYPE_ISSUE
                )
                ->where(
                    'status',
                    InventoryTransaction::STATUS_DRAFT
                )
                ->lockForUpdate()
                ->get()
                ->keyBy('warehouse_id');

            /*
            | Cancel drafts that no longer have pending parts
            */

            foreach ($existingDrafts as $warehouseId => $draft) {
                if (!$partsByWarehouse->has((int) $warehouseId)) {
                    $this->draftService->cancel($draft->id);
                }
            }

            /*
            | Create or refresh one draft for each warehouse
            */

            $preparedTransactions = collect();

            foreach ($partsByWarehouse as $warehouseId => $warehouseParts) {
                $warehouseId = (int) $warehouseId;

                $warehouse = $warehouses->get($warehouseId);

                $items = [];

                foreach ($warehouseParts as $maintenancePart) {
                    $part = $maintenancePart->part;

                    if (
                        !$part ||
                        !$part->is_active ||
                        !$part->is_stock_tracked
                    ) {
                        throw ValidationException::withMessages([
                            'parts' => [
                                "Part '{$maintenancePart->part_name}' is inactive or is not inventory-tracked.",
                            ],
                        ]);
                    }

                    $items[] = [
                        'part_id' => $maintenancePart->part_id,
                        'maintenance_part_id' => $maintenancePart->id,
                        'quantity' => $maintenancePart->quantity,
                        'notes' => 'Maintenance part #' . $maintenancePart->id,
                    ];
                }

                $data = [
                    'maintenance_visit_id' => $visit->id,

                    'transaction_type' => InventoryTransaction::TYPE_ISSUE,

                    'warehouse_id' => $warehouse->id,

                    'transaction_date' => now(),

                    'reference_number' => sprintf(
                        'MAINT-%d-VISIT-%d-WH-%d',
                        $maintenance->id,
                        $visit->id,
                        $warehouse->id
                    ),

                    'notes' => sprintf(
                        'Spare parts issue for maintenance #%d, visit #%d, warehouse: %s.',
                        $maintenance->id,
                        $visit->id,
                        $warehouse->name
                    ),

                    'items' => $items,
                ];

                $draft = $existingDrafts->get($warehouseId);

                if ($draft) {
                    $transaction = $this->draftService->update(
                        $draft->id,
                        $data
                    );
                } else {
                    $transaction = $this->draftService->create(
                        $data,
                        $userId
                    );
                }

                $preparedTransactions->push($transaction);
            }

            return $preparedTransactions->values();
        });
    }
}