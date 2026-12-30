<?php

namespace App\Services;

use App\Models\AfterInspection;
use App\Models\AfterInspectionItem;
use App\Models\AfterInspectionResult;
use App\Models\Crane;
use App\Models\Part;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\AfterInspectionAttachment;

class AfterInspectionService
{
    public function getChecklistItems(Vehicle|Crane $asset)
    {
        $query = AfterInspectionItem::query()->active();

        if ($asset instanceof Vehicle) {
            $query->where('asset_type', AfterInspection::ASSET_TYPE_VEHICLE)
                ->whereNull('crane_type');
        } else {
            if (!in_array($asset->crane_type, Crane::CRANE_TYPES, true)) {
                throw ValidationException::withMessages([
                    'asset_id' => 'The selected crane has an invalid crane type.',
                ]);
            }

            $query->where('asset_type', AfterInspection::ASSET_TYPE_CRANE)
                ->where('crane_type', $asset->crane_type);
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
): AfterInspection {
    return DB::transaction(function () use ($asset, $user, $data) {
        $checklistItems = $this->getChecklistItems($asset);

        if ($checklistItems->isEmpty()) {
            throw ValidationException::withMessages([
                'checklist' => 'No active After Inspection checklist items are configured for this asset.',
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
            ? AfterInspection::ASSET_TYPE_VEHICLE
            : AfterInspection::ASSET_TYPE_CRANE;

        $afterInspection = AfterInspection::create([
            'after_inspection_no' => 'AI-' . Str::ulid(),
            'inspection_id' => null,
            'asset_type' => $assetType,
            'vehicle_id' => $asset instanceof Vehicle ? $asset->id : null,
            'crane_id' => $asset instanceof Crane ? $asset->id : null,
            'performed_by' => $user->id,
            'performed_at' => $data['performed_at'],
            'status' => AfterInspection::STATUS_DRAFT,
            'general_notes' => $data['general_notes'] ?? null,
        ]);

        foreach ($checklistItems as $item) {
            $resultData = $submittedResults[$item->id];

            $result = $afterInspection->results()->create([
                'after_inspection_item_id' => $item->id,
                'item_name_snapshot' => $item->name,
                'is_completed' => (bool) ($resultData['is_completed'] ?? false),
                'other' => $resultData['other'] ?? null,
            ]);

            foreach ($resultData['parts'] ?? [] as $partData) {
                $this->createResultPart($result, $partData);
            }

            $this->attachTemporaryUploads(
                $resultData['attachment_token'] ?? null,
                $result,
                $user
            );
        }

        return $afterInspection->load([
            'vehicle',
            'crane',
            'performer',
            'results.parts',
            'results.attachments',
        ]);
    });
}

    /*
    | Update
    */

    public function update(
    AfterInspection $afterInspection,
    User $user,
    array $data
): AfterInspection {
    return DB::transaction(function () use ($afterInspection, $user, $data) {
        $afterInspection = AfterInspection::query()
            ->lockForUpdate()
            ->findOrFail($afterInspection->id);

        if (!$afterInspection->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'This After Inspection can no longer be edited.',
            ]);
        }

        // The asset relationship must never change during editing.
        $assetIsValid = match ($afterInspection->asset_type) {
            AfterInspection::ASSET_TYPE_VEHICLE =>
                $afterInspection->vehicle_id !== null
                && $afterInspection->crane_id === null,

            AfterInspection::ASSET_TYPE_CRANE =>
                $afterInspection->crane_id !== null
                && $afterInspection->vehicle_id === null,

            default => false,
        };

        if (!$assetIsValid) {
            throw ValidationException::withMessages([
                'asset_type' => 'This After Inspection has an invalid asset relationship.',
            ]);
        }

        $existingResults = $afterInspection->results()
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $submittedResults = $data['results'] ?? [];

        // Only result IDs belonging to this After Inspection are accepted.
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
                'results' => 'The submitted checklist does not match this After Inspection.',
            ]);
        }

        $afterInspection->update([
            'performed_at' => $data['performed_at'],
            'general_notes' => $data['general_notes'] ?? null,
        ]);

        foreach ($existingResults as $resultId => $result) {
            $resultData = $submittedResults[$resultId];

            $result->update([
                'is_completed' => (bool) ($resultData['is_completed'] ?? false),
                'other' => $resultData['other'] ?? null,
            ]);

            // Synchronize spare parts. This does not post or deduct inventory.
            $this->syncResultParts(
                $result,
                $resultData['parts'] ?? []
            );

            // Associate only newly uploaded temporary attachments.
            // Existing attachments already linked to this result are preserved.
            $this->attachTemporaryUploads(
                $resultData['attachment_token'] ?? null,
                $result,
                $user
            );
        }

        return $afterInspection->fresh([
            'vehicle',
            'crane',
            'performer',
            'reviewer',
            'results.parts',
            'results.attachments',
        ]);
    });
}

    private function syncResultParts(
        AfterInspectionResult $result,
        array $submittedParts
    ): void {
        $existingParts = $result->parts()
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($submittedParts as $partData) {
            $isCustomerPart = (bool) $partData['is_customer_part'];

            $matchedPart = $existingParts->first(function ($existing) use ($isCustomerPart, $partData) {
                if ($existing->is_customer_part !== $isCustomerPart) {
                    return false;
                }

                if ($isCustomerPart) {
                    return $existing->part_code_snapshot === trim($partData['part_code'] ?? '')
                        && $existing->part_name_snapshot === trim($partData['part_name'] ?? '');
                }

                return (int) $existing->part_id === (int) ($partData['part_id'] ?? 0)
                    && (int) $existing->warehouse_id === (int) ($partData['warehouse_id'] ?? 0);
            });

            if ($matchedPart) {
                if (!is_numeric($partData['quantity'] ?? null) || (float) $partData['quantity'] <= 0) {
                    throw ValidationException::withMessages([
                        'results' => 'Spare-part quantity must be greater than zero.',
                    ]);
                }

                // Preserve original part and warehouse snapshots.
                $matchedPart->update([
                    'quantity' => $partData['quantity'],
                ]);

                $existingParts->forget($matchedPart->id);

                continue;
            }

            // New or changed part: create fresh snapshots.
            $this->createResultPart($result, $partData);
        }

        // Remove rows that the user deleted from the modal.
        foreach ($existingParts as $unusedPart) {
            $unusedPart->delete();
        }
    }
    /*
    | Create a spare-part row
    */

    private function createResultPart(
        AfterInspectionResult $result,
        array $data
    ): void {
        $isCustomerPart = (bool) ($data['is_customer_part'] ?? false);
        $quantity = $data['quantity'] ?? null;

        if (!is_numeric($quantity) || (float) $quantity <= 0) {
            throw ValidationException::withMessages([
                'results' => 'Spare-part quantity must be greater than zero.',
            ]);
        }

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

    private function attachTemporaryUploads(
    ?string $token,
    AfterInspectionResult $result,
    User $user
): void {
    if (!$token) {
        return;
    }

    if (!Str::isUuid($token)) {
        throw ValidationException::withMessages([
            'results' => 'An invalid attachment upload token was submitted.',
        ]);
    }

    $attachments = AfterInspectionAttachment::query()
        ->where('upload_token', $token)
        ->where('uploaded_by', $user->id)
        ->whereNull('after_inspection_result_id')
        ->whereNotNull('expires_at')
        ->where('expires_at', '>', now())
        ->lockForUpdate()
        ->get();

    foreach ($attachments as $attachment) {
        $attachment->update([
            'after_inspection_result_id' => $result->id,
            'upload_token' => null,
            'expires_at' => null,
        ]);
    }
}
}
