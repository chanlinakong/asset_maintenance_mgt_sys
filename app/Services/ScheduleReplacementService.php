<?php

namespace App\Services;

use App\Models\Crane;
use App\Models\Part;
use App\Models\ScheduleReplacement;
use App\Models\ScheduleReplacementItem;
use App\Models\ScheduleReplacementResult;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ScheduleReplacementService
{
    /*
    | Checklist
    */

    public function getChecklistItems(Vehicle|Crane $asset)
    {
        $query = ScheduleReplacementItem::query()
            ->where('is_active', true);

        if ($asset instanceof Vehicle) {
            $query->where(
                'asset_type',
                ScheduleReplacement::ASSET_TYPE_VEHICLE
            )->whereNull('crane_type');
        } else {
            if (!in_array($asset->crane_type, Crane::CRANE_TYPES, true)) {
                throw ValidationException::withMessages([
                    'asset_id' => 'The selected crane has an invalid crane type.',
                ]);
            }

            $query->where(
                'asset_type',
                ScheduleReplacement::ASSET_TYPE_CRANE
            )->where('crane_type', $asset->crane_type);
        }

        return $query
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /*
    | Create
    */

    public function create(
        Vehicle|Crane $asset,
        User $user,
        array $data
    ): ScheduleReplacement {
        return DB::transaction(function () use ($asset, $user, $data) {

            $checklistItems = $this->getChecklistItems($asset);

            if ($checklistItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'checklist' => 'No active Schedule Replacement checklist items are configured for this asset.',
                ]);
            }

            $submittedResults = $data['results'] ?? [];

            $expectedIds = $checklistItems->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->sort()
                ->values()
                ->all();

            $submittedIds = collect(array_keys($submittedResults))
                ->map(fn ($id) => (string) $id)
                ->sort()
                ->values()
                ->all();

            if ($expectedIds !== $submittedIds) {
                throw ValidationException::withMessages([
                    'results' => 'The submitted checklist does not match the selected asset.',
                ]);
            }

            $assetType = $asset instanceof Vehicle
                ? ScheduleReplacement::ASSET_TYPE_VEHICLE
                : ScheduleReplacement::ASSET_TYPE_CRANE;

            $replacement = ScheduleReplacement::create([
                'schedule_replacement_no' => 'SR-' . Str::ulid(),
                'inspection_id' => null,
                'asset_type' => $assetType,
                'vehicle_id' => $asset instanceof Vehicle ? $asset->id : null,
                'crane_id' => $asset instanceof Crane ? $asset->id : null,
                'performed_by' => $user->id,
                'performed_at' => $data['performed_at'],
                'status' => ScheduleReplacement::STATUS_DRAFT,
                'general_notes' => $data['general_notes'] ?? null,
            ]);

            foreach ($checklistItems as $item) {
                $resultData = $submittedResults[$item->id];

                $result = $replacement->results()->create([
                    'schedule_replacement_item_id' => $item->id,
                    'item_name_snapshot' => $item->name,
                    'is_completed' => (bool) $resultData['is_completed'],
                    'other' => $resultData['other'] ?? null,
                ]);

                foreach ($resultData['parts'] ?? [] as $partData) {
                    $this->createResultPart($result, $partData);
                }
            }

            return $replacement->load([
                'vehicle',
                'crane',
                'performedBy',
                'results.parts',
            ]);
        });
    }

    /*
    | Update
    */

    public function update(
        ScheduleReplacement $replacement,
        array $data
    ): ScheduleReplacement {
        return DB::transaction(function () use ($replacement, $data) {

            $replacement = ScheduleReplacement::query()
                ->lockForUpdate()
                ->findOrFail($replacement->id);

            if (!$replacement->isEditable()) {
                throw ValidationException::withMessages([
                    'status' => 'This Schedule Replacement can no longer be edited.',
                ]);
            }

            // The asset relationship must never change during editing.
            $assetIsValid = match ($replacement->asset_type) {
                ScheduleReplacement::ASSET_TYPE_VEHICLE =>
                    $replacement->vehicle_id !== null
                    && $replacement->crane_id === null,

                ScheduleReplacement::ASSET_TYPE_CRANE =>
                    $replacement->crane_id !== null
                    && $replacement->vehicle_id === null,

                default => false,
            };

            if (!$assetIsValid) {
                throw ValidationException::withMessages([
                    'asset_type' => 'This Schedule Replacement has an invalid asset relationship.',
                ]);
            }

            $existingResults = $replacement->results()
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $submittedResults = $data['results'] ?? [];

            $expectedIds = $existingResults->keys()
                ->map(fn ($id) => (string) $id)
                ->sort()
                ->values()
                ->all();

            $submittedIds = collect(array_keys($submittedResults))
                ->map(fn ($id) => (string) $id)
                ->sort()
                ->values()
                ->all();

            if ($expectedIds !== $submittedIds) {
                throw ValidationException::withMessages([
                    'results' => 'The submitted checklist does not match this Schedule Replacement.',
                ]);
            }

            $replacement->update([
                'performed_at' => $data['performed_at'],
                'general_notes' => $data['general_notes'] ?? null,
            ]);

            foreach ($existingResults as $resultId => $result) {
                $resultData = $submittedResults[$resultId];

                $result->update([
                    'is_completed' => (bool) $resultData['is_completed'],
                    'other' => $resultData['other'] ?? null,
                ]);

                $this->syncResultParts(
                    $result,
                    $resultData['parts'] ?? []
                );
            }

            return $replacement->fresh([
                'vehicle',
                'crane',
                'performedBy',
                'reviewedBy',
                'results.parts',
            ]);
        });
    }

    /*
    | Synchronize Parts
    */

    private function syncResultParts(
        ScheduleReplacementResult $result,
        array $submittedParts
    ): void {
        $existingParts = $result->parts()
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($submittedParts as $partData) {
            $isCustomerPart = (bool) $partData['is_customer_part'];

            $matchedPart = $existingParts->first(
                function ($existing) use ($isCustomerPart, $partData) {

                    if ($existing->is_customer_part !== $isCustomerPart) {
                        return false;
                    }

                    if ($isCustomerPart) {
                        return $existing->part_code_snapshot === trim($partData['part_code'] ?? '')
                            && $existing->part_name_snapshot === trim($partData['part_name'] ?? '');
                    }

                    return (int) $existing->part_id === (int) ($partData['part_id'] ?? 0)
                        && (int) $existing->warehouse_id === (int) ($partData['warehouse_id'] ?? 0);
                }
            );

            if ($matchedPart) {
                $this->validateQuantity($partData['quantity'] ?? null);

                // Preserve original snapshots.
                $matchedPart->update([
                    'quantity' => $partData['quantity'],
                ]);

                $existingParts->forget($matchedPart->id);

                continue;
            }

            $this->createResultPart($result, $partData);
        }

        // Remove parts deleted from the form.
        foreach ($existingParts as $unusedPart) {
            $unusedPart->delete();
        }
    }

    /*
    | Create Result Part
    */

    private function createResultPart(
        ScheduleReplacementResult $result,
        array $data
    ): void {
        $isCustomerPart = (bool) ($data['is_customer_part'] ?? false);

        $quantity = $data['quantity'] ?? null;

        $this->validateQuantity($quantity);

        if ($isCustomerPart) {
            $partCode = trim($data['part_code'] ?? '');
            $partName = trim($data['part_name'] ?? '');

            if ($partCode === '' || $partName === '') {
                throw ValidationException::withMessages([
                    'results' => 'Customer part code and name are required.',
                ]);
            }

            $result->parts()->create([
                'is_customer_part' => true,
                'part_id' => null,
                'part_code_snapshot' => $partCode,
                'part_name_snapshot' => $partName,
                'warehouse_id' => null,
                'warehouse_code_snapshot' => null,
                'warehouse_name_snapshot' => null,
                'quantity' => $quantity,
            ]);

            return;
        }

        $partId = $data['part_id'] ?? null;
        $warehouseId = $data['warehouse_id'] ?? null;

        if (!$partId || !$warehouseId) {
            throw ValidationException::withMessages([
                'results' => 'Select both a company part and warehouse.',
            ]);
        }

        $part = Part::query()
            ->whereKey($partId)
            ->lockForUpdate()
            ->first();

        $warehouse = Warehouse::query()
            ->whereKey($warehouseId)
            ->lockForUpdate()
            ->first();

        if (!$part || !$warehouse) {
            throw ValidationException::withMessages([
                'results' => 'The selected company part or warehouse does not exist.',
            ]);
        }

        if (!$part->is_active || !$warehouse->is_active) {
            throw ValidationException::withMessages([
                'results' => 'The selected company part or warehouse is inactive.',
            ]);
        }

        $result->parts()->create([
            'is_customer_part' => false,
            'part_id' => $part->id,
            'part_code_snapshot' => $part->part_code,
            'part_name_snapshot' => $part->name,
            'warehouse_id' => $warehouse->id,
            'warehouse_code_snapshot' => $warehouse->warehouse_code,
            'warehouse_name_snapshot' => $warehouse->name,
            'quantity' => $quantity,
        ]);
    }

    /*
    | Quantity Validation
    */

    private function validateQuantity(mixed $quantity): void
    {
        if (!is_numeric($quantity) || (float) $quantity <= 0) {
            throw ValidationException::withMessages([
                'results' => 'Spare-part quantity must be greater than zero.',
            ]);
        }
    }
}
