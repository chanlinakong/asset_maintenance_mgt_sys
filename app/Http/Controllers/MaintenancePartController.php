<?php

namespace App\Http\Controllers;

use App\Enums\MaintenanceStatus;
use App\Models\InventoryFifoLayer;
use App\Models\InventoryTransaction;
use App\Models\MaintenancePart;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceRecordDefect;
use App\Models\MaintenanceRepairWork;
use App\Models\MaintenanceVisit;
use App\Models\Part;
use App\Models\Warehouse;
use App\Services\Inventory\InventoryTransactionDraftService;
use App\Services\Inventory\MaintenanceVisitIssueDraftService;
use App\Services\Inventory\MaintenanceVisitIssuePostingService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MaintenancePartController extends Controller
{
    use AuthorizesRequests;

    /*
    | Verify ownership
    */

    private function verifyOwnership(
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect,
        MaintenanceRepairWork $repairWork
    ): void {
        $this->authorize('update', $maintenance);

        abort_unless(
            $maintenance->status === MaintenanceStatus::InProgress,
            403,
            'Spare parts can only be managed while maintenance is In Progress.'
        );

        abort_unless(
            (int) $visit->maintenance_record_id === (int) $maintenance->id
                && $visit->status === 'in_progress',
            404
        );

        abort_unless(
            (int) $recordDefect->maintenance_record_id === (int) $maintenance->id,
            404
        );

        abort_unless(
            (int) $repairWork->maintenance_record_defect_id === (int) $recordDefect->id
                && (int) $repairWork->maintenance_visit_id === (int) $visit->id,
            404
        );

        abort_if(
            $recordDefect->repair_outcome === 'resolved',
            403,
            'This defect has already been resolved. Its repair activities cannot be changed.'
        );
    }

    private function verifyVisitForInventoryIssue(
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit
    ): void {
        $this->authorize('update', $maintenance);

        abort_unless(
            $maintenance->status === MaintenanceStatus::InProgress,
            403,
            'Maintenance must be In Progress.'
        );

        abort_unless(
            (int) $visit->maintenance_record_id === (int) $maintenance->id
                && $visit->status === 'in_progress',
            404
        );
    }

    /*
    | Refresh maintenance costs
    |
    | Only actual FIFO cost contributes to company maintenance expense.
    | Customer-supplied parts have total_cost = 0.
    | Unissued company parts also have total_cost = 0.
    |
    */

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

    /*
    | Consistent JSON payload for Alpine.js
    */

    private function maintenancePartPayload(
        MaintenancePart $maintenancePart,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect,
        MaintenanceRepairWork $repairWork
    ): array {
        $maintenancePart->loadMissing('warehouse');

        return [
            'id' => $maintenancePart->id,

            'source' => $maintenancePart->source,
            'part_id' => $maintenancePart->part_id,
            'warehouse_id' => $maintenancePart->warehouse_id,
            'warehouse_name' => $maintenancePart->warehouse?->name,

            'part_name' => $maintenancePart->part_name,
            'part_code' => $maintenancePart->part_code,
            'unit' => $maintenancePart->unit,

            'quantity' => (float) $maintenancePart->quantity,

            'sale_unit_price' => $maintenancePart->sale_unit_price !== null
                ? (float) $maintenancePart->sale_unit_price
                : null,

            'sale_total' => $maintenancePart->sale_total !== null
                ? (float) $maintenancePart->sale_total
                : null,

            'unit_cost' => (float) $maintenancePart->unit_cost,
            'total_cost' => (float) $maintenancePart->total_cost,

            'is_issued' => $maintenancePart->inventory_transaction_item_id !== null,

            'update_url' => route('maintenance.parts.update', [
                $maintenance,
                $visit,
                $recordDefect,
                $repairWork,
                $maintenancePart,
            ]),

            'delete_url' => route('maintenance.parts.destroy', [
                $maintenance,
                $visit,
                $recordDefect,
                $repairWork,
                $maintenancePart,
            ]),
        ];
    }

    /*
    | Add a spare part to a repair activity
    |
    | Company:
    | - Must reference an active, stock-tracked catalogue part.
    | - Must select an active warehouse.
    | - Saves catalogue snapshots.
    |
    | Customer:
    | - Manually enters the part name and optional code.
    | - Does not reference a company catalogue part.
    | - Does not reference a company warehouse.
    | - Does not enter the FIFO issue workflow.
    |
    | Neither source deducts stock here.
    |
    */

    public function store(
        Request $request,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect,
        MaintenanceRepairWork $repairWork
    ) {
        $this->verifyOwnership(
            $maintenance,
            $visit,
            $recordDefect,
            $repairWork
        );

        $validated = $request->validate([
            'source' => [
                'required',
                Rule::in(['company', 'customer']),
            ],

            'part_id' => [
                'nullable',
                'required_if:source,company',
                'integer',
                Rule::exists('parts', 'id')->where(
                    fn($query) => $query
                        ->where('is_active', true)
                        ->where('is_stock_tracked', true)
                ),
            ],

            'warehouse_id' => [
                'nullable',
                'required_if:source,company',
                'integer',
                Rule::exists('warehouses', 'id')->where(
                    fn($query) => $query->where('is_active', true)
                ),
            ],

            'part_name' => [
                'nullable',
                'required_if:source,customer',
                'string',
                'max:150',
            ],

            'part_code' => [
                'nullable',
                'string',
                'max:50',
            ],

            'quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999',
            ],
        ]);

        $maintenancePart = DB::transaction(function () use (
            $validated,
            $maintenance,
            $visit,
            $recordDefect,
            $repairWork
        ) {
            MaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($maintenance->id);

            $lockedRepairWork = MaintenanceRepairWork::query()
                ->where('maintenance_record_defect_id', $recordDefect->id)
                ->where('maintenance_visit_id', $visit->id)
                ->lockForUpdate()
                ->findOrFail($repairWork->id);

            $source = $validated['source'];

            $part = null;
            $warehouse = null;

            if ($source === 'company') {
                $part = Part::query()
                    ->with('partUnit')
                    ->where('is_active', true)
                    ->where('is_stock_tracked', true)
                    ->lockForUpdate()
                    ->findOrFail($validated['part_id']);

                $warehouse = Warehouse::query()
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->findOrFail($validated['warehouse_id']);

                // The same catalogue part may be added from another warehouse.
                // Prevent duplicates only within the same warehouse.
                $alreadyAdded = $lockedRepairWork->maintenanceParts()
                    ->where('source', 'company')
                    ->where('part_id', $part->id)
                    ->where('warehouse_id', $warehouse->id)
                    ->exists();

                if ($alreadyAdded) {
                    throw ValidationException::withMessages([
                        'part_id' => [
                            'This part has already been added from this warehouse. Edit its quantity instead.',
                        ],
                    ]);
                }

                $partName = $part->name;
                $partCode = $part->part_code;

                $unit = $part->partUnit?->abbreviation
                    ?? $part->partUnit?->name
                    ?? null;

                $saleUnitPrice = BigDecimal::of(
                    (string) ($part->default_sale_price ?? 0)
                )->toScale(2, RoundingMode::HalfUp);

                $saleTotal = BigDecimal::of(
                    (string) $validated['quantity']
                )
                    ->multipliedBy($saleUnitPrice)
                    ->toScale(2, RoundingMode::HalfUp);
            } else {
                $partName = trim($validated['part_name']);

                $partCode = filled($validated['part_code'] ?? null)
                    ? trim($validated['part_code'])
                    : null;

                $unit = null;

                // Customer-supplied parts have no company catalogue price.
                $saleUnitPrice = null;
                $saleTotal = null;
            }

            $maintenancePart = $lockedRepairWork->maintenanceParts()->create([
                'maintenance_record_id' => $maintenance->id,

                'source' => $source,

                'part_id' => $part?->id,
                'warehouse_id' => $warehouse?->id,

                'part_name' => $partName,
                'part_code' => $partCode,
                'unit' => $unit,

                'quantity' => $validated['quantity'],

                // Actual FIFO cost is assigned only after inventory posting.
                'unit_cost' => 0,
                'total_cost' => 0,

                'sale_unit_price' => $saleUnitPrice?->__toString(),
                'sale_total' => $saleTotal?->__toString(),

                'inventory_transaction_item_id' => null,
            ]);

            $this->refreshMaintenanceCosts($maintenance->id);

            return $maintenancePart->load('warehouse');
        });

        $data = $this->maintenancePartPayload(
            $maintenancePart,
            $maintenance,
            $visit,
            $recordDefect,
            $repairWork
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Spare part added successfully. Inventory stock has not been deducted.',
                'part' => $data,
            ], 201);
        }

        return back()->with('success', 'Spare part added successfully.');
    }

    /*
    | Update an unissued spare part
    |
    | Only quantity can be changed.
    | Source, catalogue part, and warehouse cannot be changed.
    | Issued parts cannot be edited.
    |
    */

    public function update(
        Request $request,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect,
        MaintenanceRepairWork $repairWork,
        MaintenancePart $maintenancePart
    ) {
        $this->verifyOwnership(
            $maintenance,
            $visit,
            $recordDefect,
            $repairWork
        );

        abort_unless(
            (int) $maintenancePart->maintenance_repair_work_id === (int) $repairWork->id,
            404
        );

        $validated = $request->validate([
            'quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999',
            ],
        ]);

        DB::transaction(function () use (
            $maintenance,
            $visit,
            $recordDefect,
            $repairWork,
            $maintenancePart,
            $validated
        ) {
            MaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($maintenance->id);

            $lockedRepairWork = MaintenanceRepairWork::query()
                ->where('maintenance_record_defect_id', $recordDefect->id)
                ->where('maintenance_visit_id', $visit->id)
                ->lockForUpdate()
                ->findOrFail($repairWork->id);

            $lockedPart = $lockedRepairWork->maintenanceParts()
                ->lockForUpdate()
                ->findOrFail($maintenancePart->id);

            if ($lockedPart->inventory_transaction_item_id !== null) {
                throw ValidationException::withMessages([
                    'quantity' => [
                        'An issued spare part cannot be edited. Use an inventory return or reversal to correct it.',
                    ],
                ]);
            }

            // Preserve null selling prices for customer-supplied parts.
            $saleTotal = null;

            if ($lockedPart->sale_unit_price !== null) {
                $saleTotal = BigDecimal::of(
                    (string) $validated['quantity']
                )
                    ->multipliedBy(
                        BigDecimal::of((string) $lockedPart->sale_unit_price)
                    )
                    ->toScale(2, RoundingMode::HalfUp);
            }

            $lockedPart->update([
                'quantity' => $validated['quantity'],
                'sale_total' => $saleTotal?->__toString(),
            ]);

            $this->refreshMaintenanceCosts($maintenance->id);
        });

        $maintenancePart->refresh()->load('warehouse');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Spare part quantity updated successfully.',
                'part' => $this->maintenancePartPayload(
                    $maintenancePart,
                    $maintenance,
                    $visit,
                    $recordDefect,
                    $repairWork
                ),
            ]);
        }

        return back()->with(
            'success',
            'Spare part quantity updated successfully.'
        );
    }

    /*
    | Remove an unissued spare part
    |
    | If an active draft references this part, cancel that entire draft first.
    | This prevents a stale draft from being posted after the part is deleted.
    |
    */

    public function destroy(
        Request $request,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect,
        MaintenanceRepairWork $repairWork,
        MaintenancePart $maintenancePart,
        InventoryTransactionDraftService $draftService
    ) {
        $this->verifyOwnership(
            $maintenance,
            $visit,
            $recordDefect,
            $repairWork
        );

        abort_unless(
            (int) $maintenancePart->maintenance_repair_work_id === (int) $repairWork->id,
            404
        );

        DB::transaction(function () use (
            $maintenance,
            $visit,
            $recordDefect,
            $repairWork,
            $maintenancePart,
            $draftService
        ) {
            MaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($maintenance->id);

            $lockedRepairWork = MaintenanceRepairWork::query()
                ->where('maintenance_record_defect_id', $recordDefect->id)
                ->where('maintenance_visit_id', $visit->id)
                ->lockForUpdate()
                ->findOrFail($repairWork->id);

            $lockedPart = $lockedRepairWork->maintenanceParts()
                ->lockForUpdate()
                ->findOrFail($maintenancePart->id);

            if ($lockedPart->inventory_transaction_item_id !== null) {
                throw ValidationException::withMessages([
                    'part' => [
                        'This spare part has already been issued. It cannot be deleted. Use an inventory return or reversal.',
                    ],
                ]);
            }

            // Find any active draft transaction containing this maintenance part.
            $draftIds = InventoryTransaction::query()
                ->where('status', InventoryTransaction::STATUS_DRAFT)
                ->whereHas('items', function ($query) use ($lockedPart) {
                    $query->where('maintenance_part_id', $lockedPart->id);
                })
                ->lockForUpdate()
                ->pluck('id');

            // Cancel the entire draft because its item list is now outdated.
            foreach ($draftIds as $draftId) {
                $draftService->cancel((int) $draftId);
            }

            $lockedPart->delete();

            $this->refreshMaintenanceCosts($maintenance->id);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Spare part removed successfully.',
                'deleted_id' => $maintenancePart->id,
            ]);
        }

        return back()->with(
            'success',
            'Spare part removed successfully.'
        );
    }

    /*
    | Check available stock
    |
    | If part_id is supplied, check that selected catalogue part.
    | Otherwise, return availability for pending company parts already
    | assigned to this repair activity and warehouse.
    |
    | Availability comes from remaining FIFO layers, not parts.stock_quantity.
    |
    */

    public function availability(
        Request $request,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect,
        MaintenanceRepairWork $repairWork
    ) {
        $this->verifyOwnership(
            $maintenance,
            $visit,
            $recordDefect,
            $repairWork
        );

        $validated = $request->validate([
            'warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')->where(
                    fn($query) => $query->where('is_active', true)
                ),
            ],

            'part_id' => [
                'nullable',
                'integer',
                Rule::exists('parts', 'id')->where(
                    fn($query) => $query
                        ->where('is_active', true)
                        ->where('is_stock_tracked', true)
                ),
            ],
        ]);

        $warehouse = Warehouse::query()
            ->where('is_active', true)
            ->findOrFail($validated['warehouse_id']);

        if (!empty($validated['part_id'])) {
            // Availability for the part currently selected in the add modal.
            $partIds = collect([(int) $validated['part_id']]);
        } else {
            // Availability for pending parts already assigned to this warehouse.
            $partIds = $repairWork->maintenanceParts()
                ->where('source', 'company')
                ->where('warehouse_id', $warehouse->id)
                ->whereNull('inventory_transaction_item_id')
                ->whereNotNull('part_id')
                ->distinct()
                ->pluck('part_id');
        }

        if ($partIds->isEmpty()) {
            return response()->json([
                'warehouse_id' => $warehouse->id,
                'availability' => [],
            ]);
        }

        $availability = InventoryFifoLayer::query()
            ->available()
            ->forWarehouse($warehouse->id)
            ->whereIn('part_id', $partIds)
            ->selectRaw(
                'part_id, SUM(remaining_quantity) as available_quantity'
            )
            ->groupBy('part_id')
            ->pluck('available_quantity', 'part_id');

        $result = $partIds->mapWithKeys(function ($partId) use ($availability) {
            return [
                $partId => (string) ($availability[$partId] ?? '0.000'),
            ];
        });

        return response()->json([
            'warehouse_id' => $warehouse->id,
            'availability' => $result,
        ]);
    }

    /*
    | Prepare visit-level inventory issue draft
    */

    public function prepareIssue(
        Request $request,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceVisitIssueDraftService $draftService
    ) {
        $this->verifyVisitForInventoryIssue($maintenance, $visit);

        $transactions = $draftService->prepare(
            $visit->id,
            (int) $request->user()->id
        );

        $transactions->each(function ($transaction) {
            $transaction->load([
                'warehouse',
                'items.maintenancePart',
                'items.part',
            ]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $transactions->isEmpty()
                    ? 'There are no unissued company-owned parts to prepare.'
                    : 'Inventory issue drafts prepared successfully. Stock has not been deducted.',

                'transactions' => $transactions->map(function ($transaction) use (
                    $maintenance,
                    $visit
                ) {
                    return [
                        'id' => $transaction->id,

                        'warehouse_id' => $transaction->warehouse_id,
                        'warehouse_name' => $transaction->warehouse?->name
                            ?? 'Unknown warehouse',

                        'transaction_number' => $transaction->transaction_number,

                        'status' => $transaction->status instanceof \BackedEnum
                            ? $transaction->status->value
                            : $transaction->status,

                        'items' => $transaction->items->map(fn($item) => [
                            'id' => $item->id,
                            'maintenance_part_id' => $item->maintenance_part_id,
                            'part_id' => $item->part_id,

                            'part_name' => $item->maintenancePart?->part_name
                                ?? $item->part?->name,

                            'part_code' => $item->maintenancePart?->part_code
                                ?? $item->part?->part_code,

                            'quantity' => (string) $item->quantity,
                        ])->values(),

                        'post_url' => route(
                            'maintenance.visits.inventory-issue.post',
                            [$maintenance, $visit, $transaction->id]
                        ),
                    ];
                })->values(),
            ]);
        }

        return back()->with(
            'success',
            'Inventory issue drafts prepared successfully. Stock has not been deducted.'
        );
    }

    /*
    | Post visit-level inventory issue
    */

    public function postIssue(
        Request $request,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        int $transactionId,
        MaintenanceVisitIssuePostingService $postingService
    ) {
        $this->verifyVisitForInventoryIssue($maintenance, $visit);

        $transaction = $postingService->post(
            $visit->id,
            $transactionId,
            (int) $request->user()->id
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Inventory issue posted successfully. Stock and FIFO costs have been updated.',

                'transaction' => [
                    'id' => $transaction->id,
                    'transaction_number' => $transaction->transaction_number,
                    'status' => $transaction->status,
                    'posted_at' => $transaction->posted_at?->toDateTimeString(),
                ],
            ]);
        }

        return back()->with(
            'success',
            'Inventory issue posted successfully. Inventory stock and actual FIFO costs have been updated.'
        );
    }
}
