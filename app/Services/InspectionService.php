<?php

namespace App\Services;

use App\Enums\InspectionDecision;
use App\Enums\InspectionStatus;
use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\AssetDefect;
use App\Models\Crane;
use App\Models\DefectType;
use App\Models\Inspection;
use App\Models\InspectionFinding;
use App\Models\InspectionReview;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceRecordDefect;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\InspectionChecklistResult;

class InspectionService
{
    public function __construct(
        private readonly InspectionNumberService $numberService,
        private readonly InspectionChecklistService $checklistService,
    ) {}

    /*
    | Create draft
    */

    public function createDraft(array $data, User $user): Inspection
    {
        return DB::transaction(function () use ($data, $user) {
            [$asset, $assetType, $assetColumn] = $this->lockSelectedAsset($data);

            $kilometers = null;

            if ($assetType === Inspection::ASSET_TYPE_VEHICLE) {
                $kilometers = (int) $data['current_kilometers'];

                $this->validateKilometers($asset, $kilometers);
            }

            $inspection = Inspection::create([
                'inspection_no' => $this->numberService->generate(),
                'asset_type' => $assetType,
                'vehicle_id' => $assetType === Inspection::ASSET_TYPE_VEHICLE
                    ? $asset->id
                    : null,
                'crane_id' => $assetType === Inspection::ASSET_TYPE_CRANE
                    ? $asset->id
                    : null,
                'inspected_by' => $user->id,
                'inspection_date' => $data['inspection_date'],
                'current_kilometers' => $kilometers,
                'inspection_type' => $data['inspection_type'],
                'status' => InspectionStatus::Draft,
                'remark' => $data['remark'] ?? null,
            ]);

            $this->syncFindings(
                $inspection,
                $data['findings'] ?? [],
                $assetColumn,
                $asset->id
            );

            $this->syncChecklistResults(
                $inspection,
                $data['checklist_results'] ?? [],
                $assetType,
                $assetType === Inspection::ASSET_TYPE_CRANE
                    ? $asset->crane_type
                    : null
            );

            return $this->loadInspection($inspection);
        });
    }

    /*
    | Update draft
    */

    public function updateDraft(
        Inspection $inspection,
        array $data
    ): Inspection {
        return DB::transaction(function () use ($inspection, $data) {
            $inspection = Inspection::query()
                ->lockForUpdate()
                ->findOrFail($inspection->id);

            if (!$inspection->status->isEditable()) {
                throw ValidationException::withMessages([
                    'status' => 'This inspection can no longer be edited.',
                ]);
            }

            // Do not allow an existing inspection to change asset category.
            if (($data['asset_type'] ?? null) !== $inspection->asset_type) {
                throw ValidationException::withMessages([
                    'asset_type' => 'The inspection asset type cannot be changed.',
                ]);
            }

            [$asset, $assetType, $assetColumn] = $this->lockSelectedAsset(
                $data,
                $inspection
            );

            // An inspection must remain assigned to its original asset.
            if (
                $inspection->isVehicleInspection()
                && (int) $asset->id !== (int) $inspection->vehicle_id
            ) {
                throw ValidationException::withMessages([
                    'vehicle_id' => 'The vehicle assigned to this inspection cannot be changed.',
                ]);
            }

            if (
                $inspection->isCraneInspection()
                && (int) $asset->id !== (int) $inspection->crane_id
            ) {
                throw ValidationException::withMessages([
                    'crane_id' => 'The crane assigned to this inspection cannot be changed.',
                ]);
            }

            $kilometers = null;

            if ($assetType === Inspection::ASSET_TYPE_VEHICLE) {
                $kilometers = (int) $data['current_kilometers'];

                $this->validateKilometers($asset, $kilometers);
            }

            if (
                $inspection->isCraneInspection()
                && ($data['inspection_type'] ?? null) !== $inspection->inspection_type
            ) {
                throw ValidationException::withMessages([
                    'inspection_type' => 'The inspection type cannot be changed after the inspection has been created.',
                ]);
            }

            $inspection->update([
                'vehicle_id' => $assetType === Inspection::ASSET_TYPE_VEHICLE
                    ? $asset->id
                    : null,
                'crane_id' => $assetType === Inspection::ASSET_TYPE_CRANE
                    ? $asset->id
                    : null,
                'inspection_date' => $data['inspection_date'],
                'current_kilometers' => $kilometers,
                'inspection_type' => $inspection->inspection_type,
                'remark' => $data['remark'] ?? null,
            ]);

            $this->syncFindings(
                $inspection,
                $data['findings'] ?? [],
                $assetColumn,
                $asset->id
            );

            $this->syncChecklistResults(
                $inspection,
                $data['checklist_results'] ?? [],
                $assetType,
                $assetType === Inspection::ASSET_TYPE_CRANE
                    ? $asset->crane_type
                    : null
            );

            return $this->loadInspection($inspection);
        });
    }

    /*
    | Submit inspection
    */

    public function submit(Inspection $inspection): Inspection
    {
        return DB::transaction(function () use ($inspection) {
            $inspection = Inspection::query()
                ->lockForUpdate()
                ->findOrFail($inspection->id);

            if (!$inspection->status->isEditable()) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft or returned inspections can be submitted.',
                ]);
            }

            // Lock and retrieve the actual assigned asset first.
            [$asset, $assetColumn] = $this->lockInspectionAsset($inspection);

            // Validate checklist completion using the actual crane type.
            $this->validateChecklistCompletion(
                $inspection,
                $inspection->isCraneInspection()
                    ? $asset->crane_type
                    : null
            );

            if ($inspection->isVehicleInspection()) {
                if ($inspection->current_kilometers === null) {
                    throw ValidationException::withMessages([
                        'current_kilometers' => 'A kilometer reading is required for vehicle inspections.',
                    ]);
                }

                $this->validateKilometers(
                    $asset,
                    (int) $inspection->current_kilometers
                );
            } else {
                // Crane inspections must never contain a vehicle reading.
                if ($inspection->current_kilometers !== null) {
                    throw ValidationException::withMessages([
                        'current_kilometers' => 'Crane inspections must not contain a kilometer reading.',
                    ]);
                }
            }

            // Existing finding lifecycle remains unchanged.
            $findings = $inspection->findings()
                ->with(['defectType', 'assetDefect', 'previousDefect'])
                ->get();

            foreach ($findings as $finding) {
                $this->materializeFinding(
                    $finding,
                    $assetColumn,
                    $asset->id
                );
            }

            // Only vehicle inspections can update vehicle kilometers.
            if ($inspection->isVehicleInspection()) {
                $this->updateVehicleKilometers(
                    $asset,
                    (int) $inspection->current_kilometers
                );
            }

            $inspection->update([
                'status' => InspectionStatus::Submitted,
            ]);

            return $this->loadInspection($inspection);
        });
    }

    /*
    | Review inspection
    */

    public function review(
        Inspection $inspection,
        User $reviewer,
        InspectionDecision $decision,
        ?string $remark = null
    ): Inspection {
        return DB::transaction(function () use ($inspection, $reviewer, $decision, $remark) {
            $inspection = Inspection::query()
                ->lockForUpdate()
                ->findOrFail($inspection->id);

            if ($inspection->status !== InspectionStatus::Submitted) {
                throw ValidationException::withMessages([
                    'status' => 'Only submitted inspections can be reviewed.',
                ]);
            }

            if (
                $decision === InspectionDecision::Returned
                && blank($remark)
            ) {
                throw ValidationException::withMessages([
                    'remark' => 'A return reason is required.',
                ]);
            }

            if ($decision === InspectionDecision::MaintenanceRequired) {
                $this->createCorrectiveMaintenance($inspection);
            }

            InspectionReview::create([
                'inspection_id' => $inspection->id,
                'reviewer_id' => $reviewer->id,
                'decision' => $decision,
                'remark' => $remark,
                'reviewed_at' => now(),
            ]);

            $inspection->update([
                'status' => $decision->resultingStatus(),
            ]);

            return $inspection->fresh([
                'vehicle',
                'crane',
                'inspector',
                'findings.defectType',
                'findings.assetDefect',
                'findings.attachments',
                'reviews.reviewer',
                'maintenanceRecord',
                'checklistResults',
            ]);
        });
    }

    /*
    | Resolve and lock selected asset
    */

    private function lockSelectedAsset(
        array $data,
        ?Inspection $inspection = null
    ): array {
        $assetType = $data['asset_type'] ?? null;

        if (
            !in_array($assetType, [
                Inspection::ASSET_TYPE_VEHICLE,
                Inspection::ASSET_TYPE_CRANE,
            ], true)
        ) {
            throw ValidationException::withMessages([
                'asset_type' => 'The selected inspection asset type is invalid.',
            ]);
        }

        if ($assetType === Inspection::ASSET_TYPE_VEHICLE) {
            if (empty($data['vehicle_id'])) {
                throw ValidationException::withMessages([
                    'vehicle_id' => 'Please select a vehicle.',
                ]);
            }

            if (!empty($data['crane_id'])) {
                throw ValidationException::withMessages([
                    'asset_type' => 'A vehicle inspection cannot contain crane information.',
                ]);
            }

            $vehicle = $this->lockVehicle((int) $data['vehicle_id']);

            return [
                $vehicle,
                Inspection::ASSET_TYPE_VEHICLE,
                'vehicle_id',
            ];
        }

        if (empty($data['crane_id'])) {
            throw ValidationException::withMessages([
                'crane_id' => 'Please select a crane.',
            ]);
        }

        if (
            !empty($data['vehicle_id'])
            || !empty($data['current_kilometers'])
        ) {
            throw ValidationException::withMessages([
                'asset_type' => 'A crane inspection cannot contain vehicle information.',
            ]);
        }

        $expectedCraneType = $data['crane_type'] ?? null;

        if (!in_array($expectedCraneType, Crane::CRANE_TYPES, true)) {
            throw ValidationException::withMessages([
                'crane_type' => 'The selected crane inspection type must be FCC or TCC.',
            ]);
        }

        $crane = $this->lockCrane((int) $data['crane_id']);

        if ($crane->crane_type !== $expectedCraneType) {
            throw ValidationException::withMessages([
                'crane_id' => "This inspection requires a {$expectedCraneType} crane.",
            ]);
        }

        if (
            $inspection
            && (int) $inspection->crane_id !== (int) $crane->id
        ) {
            throw ValidationException::withMessages([
                'crane_id' => 'The crane assigned to this inspection cannot be changed.',
            ]);
        }

        return [
            $crane,
            Inspection::ASSET_TYPE_CRANE,
            'crane_id',
        ];
    }

    private function lockInspectionAsset(Inspection $inspection): array
    {
        if ($inspection->isVehicleInspection()) {
            if (!$inspection->vehicle_id || $inspection->crane_id !== null) {
                throw ValidationException::withMessages([
                    'asset_type' => 'This vehicle inspection has an invalid asset relationship.',
                ]);
            }

            return [
                $this->lockVehicle($inspection->vehicle_id),
                'vehicle_id',
            ];
        }

        if ($inspection->isCraneInspection()) {
            if (!$inspection->crane_id || $inspection->vehicle_id !== null) {
                throw ValidationException::withMessages([
                    'asset_type' => 'This crane inspection has an invalid asset relationship.',
                ]);
            }

            return [
                $this->lockCrane($inspection->crane_id),
                'crane_id',
            ];
        }

        throw ValidationException::withMessages([
            'asset_type' => 'The inspection has an unsupported asset type.',
        ]);
    }

    private function lockVehicle(int $vehicleId): Vehicle
    {
        return Vehicle::query()
            ->whereKey($vehicleId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function lockCrane(int $craneId): Crane
    {
        return Crane::query()
            ->whereKey($craneId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    //Synchronize inspection checklist result

    private function syncChecklistResults(
        Inspection $inspection,
        array $results,
        string $assetType,
        ?string $craneType
    ): void {
        $groups = $this->checklistService->getChecklist(
            $assetType,
            $craneType,
            $inspection->inspection_type
        );

        $isCrane = $assetType === Inspection::ASSET_TYPE_CRANE;

        // Select allowed result codes according to the asset.
        $allowedResultCodes = $isCrane
            ? InspectionChecklistResult::CRANE_RESULT_CODES
            : InspectionChecklistResult::RESULT_CODES;

        // Build an allowlist from the server-generated checklist.
        $allowed = [];

        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                $key = $this->checklistKey(
                    (int) $group['id'],
                    $item['title']
                );

                $allowed[$key] = true;
            }
        }

        // Preserve historical checklist titles already saved.
        foreach ($inspection->checklistResults()->get() as $existing) {
            $key = $this->checklistKey(
                (int) $existing->defect_type_id,
                $existing->title_snapshot
            );

            $allowed[$key] = true;
        }

        $seen = [];

        foreach ($results as $result) {
            $defectTypeId = (int) ($result['defect_type_id'] ?? 0);
            $title = trim((string) ($result['title_snapshot'] ?? ''));

            $key = $this->checklistKey($defectTypeId, $title);

            if (
                $defectTypeId <= 0
                || $title === ''
                || !isset($allowed[$key])
            ) {
                throw ValidationException::withMessages([
                    'checklist_results' =>
                    'One or more checklist items are invalid for this asset.',
                ]);
            }

            if (isset($seen[$key])) {
                throw ValidationException::withMessages([
                    'checklist_results' =>
                    'Duplicate checklist items were submitted.',
                ]);
            }

            $seen[$key] = true;

            $resultCode = $result['result_code'] ?? '';

            if (
                $resultCode !== ''
                && !in_array($resultCode, $allowedResultCodes, true)
            ) {
                throw ValidationException::withMessages([
                    'checklist_results' =>
                    $isCrane
                        ? 'One or more crane checklist results are invalid.'
                        : 'One or more vehicle checklist results are invalid.',
                ]);
            }

            // Vehicle and crane responses must remain separate.
            $attributes = [
                'result_code' => $resultCode,

                // Vehicle responses.
                'is_left' => $isCrane
                    ? false
                    : (bool) ($result['is_left'] ?? false),

                'is_right' => $isCrane
                    ? false
                    : (bool) ($result['is_right'] ?? false),

                // Crane responses.
                'is_correct' => $isCrane
                    ? (bool) ($result['is_correct'] ?? false)
                    : false,

                'is_incorrect' => $isCrane
                    ? (bool) ($result['is_incorrect'] ?? false)
                    : false,

                'note' => $result['note'] ?? null,
            ];

            $inspection->checklistResults()->updateOrCreate(
                [
                    'defect_type_id' => $defectTypeId,
                    'title_snapshot' => $title,
                ],
                $attributes
            );
        }
    }

    private function checklistKey(
        int $defectTypeId,
        string $title
    ): string {
        return $defectTypeId . '|' . $title;
    }

    /*
    | Synchronize findings
    */

    private function syncFindings(
        Inspection $inspection,
        array $findings,
        string $assetColumn,
        int $assetId
    ): void {
        $keepIds = [];

        foreach ($findings as $data) {
            $findingId = $data['id'] ?? null;

            if ($findingId) {
                $finding = $inspection->findings()
                    ->whereKey($findingId)
                    ->first();

                if (!$finding) {
                    throw ValidationException::withMessages([
                        'findings' => 'One of the selected findings does not belong to this inspection.',
                    ]);
                }

                $attributes = $this->findingAttributes(
                    $data,
                    $assetColumn,
                    $assetId
                );

                // Preserve already-created defects when editing a returned inspection.
                if (
                    in_array($finding->defect_source, ['new', 'recurrence'], true)
                    && $finding->asset_defect_id
                ) {
                    $attributes['asset_defect_id'] = $finding->asset_defect_id;
                    $attributes['recurrence_of_defect_id'] =
                        $finding->recurrence_of_defect_id;
                }

                $inspection->findings()
                    ->whereKey($findingId)
                    ->update($attributes);
            } else {
                $finding = $inspection->findings()->create(
                    $this->findingAttributes(
                        $data,
                        $assetColumn,
                        $assetId
                    )
                );
            }

            $keepIds[] = $finding->id;
        }

        $inspection->findings()
            ->whereNotIn('id', $keepIds ?: [0])
            ->delete();
    }

    /*
    | Validate finding attributes
    */

    private function findingAttributes(
        array $data,
        string $assetColumn,
        int $assetId
    ): array {
        $source = $data['defect_source'] ?? null;

        if (!in_array($source, ['existing', 'recurrence', 'new'], true)) {
            throw ValidationException::withMessages([
                'findings' => 'The selected defect source is invalid.',
            ]);
        }

        $assetDefectId = null;
        $recurrenceId = null;

        if ($source === 'existing') {
            $defect = AssetDefect::query()
                ->whereKey($data['asset_defect_id'] ?? null)
                ->where($assetColumn, $assetId)
                ->whereNull($this->otherAssetColumn($assetColumn))
                ->whereIn('status', ['open', 'in_progress'])
                ->first();

            if (!$defect) {
                throw ValidationException::withMessages([
                    'findings' => 'The selected existing defect does not belong to the selected asset or is no longer available.',
                ]);
            }

            $assetDefectId = $defect->id;
        }

        if ($source === 'recurrence') {
            $previous = AssetDefect::query()
                ->whereKey($data['recurrence_of_defect_id'] ?? null)
                ->where($assetColumn, $assetId)
                ->whereNull($this->otherAssetColumn($assetColumn))
                ->where('status', 'resolved')
                ->first();

            if (!$previous) {
                throw ValidationException::withMessages([
                    'findings' => 'The previous defect must be resolved and belong to the exact selected asset.',
                ]);
            }

            $recurrenceId = $previous->id;
        }

        $defectType = DefectType::query()
            ->whereKey($data['defect_type_id'] ?? null)
            ->where('is_active', true)
            ->first();

        if (!$defectType) {
            throw ValidationException::withMessages([
                'findings' => 'The selected defect type is inactive or unavailable.',
            ]);
        }

        return [
            'asset_defect_id' => $assetDefectId,
            'defect_type_id' => $defectType->id,
            'recurrence_of_defect_id' => $recurrenceId,
            'defect_source' => $source,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'before_description' => $data['before_description'] ?? null,
            'severity' => $data['severity'] ?? null,
            'inspector_note' => $data['inspector_note'] ?? null,
            'recommendation' => $data['recommendation'] ?? null,
            'requires_maintenance' => (bool) (
                $data['requires_maintenance'] ?? false
            ),
        ];
    }

    /*
    | Create defect records when submitting
    */

    private function materializeFinding(
        InspectionFinding $finding,
        string $assetColumn,
        int $assetId
    ): void {
        $otherAssetColumn = $this->otherAssetColumn($assetColumn);

        if ($finding->asset_defect_id) {
            $defect = AssetDefect::query()
                ->whereKey($finding->asset_defect_id)
                ->where($assetColumn, $assetId)
                ->whereNull($otherAssetColumn)
                ->whereIn('status', ['open', 'in_progress'])
                ->first();

            if (!$defect) {
                throw ValidationException::withMessages([
                    'findings' => 'An existing defect is no longer available for the selected asset.',
                ]);
            }

            return;
        }

        $attributes = [
            $assetColumn => $assetId,
            'defect_type_id' => $finding->defect_type_id,
            'title' => $finding->title,
            'description' => $finding->description,
            'status' => 'open',
            'reported_at' => now(),
        ];

        if ($finding->defect_source === 'recurrence') {
            $previous = AssetDefect::query()
                ->whereKey($finding->recurrence_of_defect_id)
                ->where($assetColumn, $assetId)
                ->whereNull($otherAssetColumn)
                ->where('status', 'resolved')
                ->first();

            if (!$previous) {
                throw ValidationException::withMessages([
                    'findings' => 'The previous resolved defect is no longer available for the selected asset.',
                ]);
            }

            $attributes['recurrence_of_defect_id'] = $previous->id;
        }

        $defect = AssetDefect::create($attributes);

        $finding->update([
            'asset_defect_id' => $defect->id,
        ]);
    }

    private function otherAssetColumn(string $assetColumn): string
    {
        return $assetColumn === 'vehicle_id'
            ? 'crane_id'
            : 'vehicle_id';
    }

    /*
    | Vehicle corrective maintenance
    */

    private function createCorrectiveMaintenance(
        Inspection $inspection
    ): MaintenanceRecord {
        if (
            $inspection->isVehicleInspection()
            && $inspection->vehicle_id
        ) {
            $assetColumn = 'vehicle_id';
            $otherAssetColumn = 'crane_id';
            $asset = $this->lockVehicle($inspection->vehicle_id);
        } elseif (
            $inspection->isCraneInspection()
            && $inspection->crane_id
        ) {
            $assetColumn = 'crane_id';
            $otherAssetColumn = 'vehicle_id';
            $asset = $this->lockCrane($inspection->crane_id);
        } else {
            throw ValidationException::withMessages([
                'decision' => 'The inspection does not have a valid assigned asset.',
            ]);
        }

        // Prevent duplicate corrective maintenance for this inspection.
        if (
            MaintenanceRecord::query()
            ->where('source_inspection_id', $inspection->id)
            ->exists()
        ) {
            throw ValidationException::withMessages([
                'decision' => 'Corrective maintenance has already been created for this inspection.',
            ]);
        }

        // Load both sources of maintenance requirements.
        $allFindings = $inspection->findings()->get();

        $findings = $allFindings
            ->where('requires_maintenance', true)
            ->values();

        $checklistResults = $inspection->checklistResults()
            ->get()
            ->filter(
                fn(InspectionChecklistResult $result) =>
                $result->requiresRepair()
            )
            ->values();

        if ($findings->isEmpty() && $checklistResults->isEmpty()) {
            throw ValidationException::withMessages([
                'decision' => 'Select at least one finding or checklist item that requires maintenance before choosing this decision.',
            ]);
        }

        // Defect ID as key prevents duplicate links.
        $defectRemarks = [];

    /*
    | 1. Materialize required inspection findings
    */

        foreach ($findings as $finding) {
            $this->materializeFinding(
                $finding,
                $assetColumn,
                $asset->id
            );

            $finding->refresh();

            if (!$finding->asset_defect_id) {
                throw ValidationException::withMessages([
                    'findings' => 'An inspection finding could not be linked to its asset defect.',
                ]);
            }

            $defectRemarks[$finding->asset_defect_id][] =
                $finding->before_description
                ?: $finding->inspector_note;
        }

    /*
    | 2. Materialize repair-required checklist results
    */
        foreach ($checklistResults as $result) {
            // Reuse a manually reported finding when it represents
            // the same defect type and checklist title.
            $matchingFinding = $allFindings->first(
                fn(InspectionFinding $finding) =>
                (int) $finding->defect_type_id === (int) $result->defect_type_id
                    && mb_strtolower(trim($finding->title))
                    === mb_strtolower(trim($result->title_snapshot))
            );

            if ($matchingFinding) {
                $this->materializeFinding(
                    $matchingFinding,
                    $assetColumn,
                    $asset->id
                );

                $matchingFinding->refresh();

                if (!$matchingFinding->asset_defect_id) {
                    throw ValidationException::withMessages([
                        'findings' => 'A checklist item could not be linked to its matching inspection finding.',
                    ]);
                }

                $assetDefectId = $matchingFinding->asset_defect_id;
            } else {
                // No matching finding: create a new registered asset defect.
                $descriptionParts = [];

                if ($inspection->isVehicleInspection()) {
                    $affectedSides = [];

                    if ($result->is_left) {
                        $affectedSides[] = 'Left';
                    }

                    if ($result->is_right) {
                        $affectedSides[] = 'Right';
                    }

                    if ($affectedSides) {
                        $descriptionParts[] = 'Affected side(s): '
                            . implode(', ', $affectedSides);
                    }
                } else {
                    if ($result->is_incorrect) {
                        $descriptionParts[] = 'Crane checklist result: Incorrect.';
                    }

                    if ($result->is_correct) {
                        $descriptionParts[] = 'Crane checklist result: Correct.';
                    }
                }

                if ($result->note) {
                    $descriptionParts[] = $result->note;
                }

                $defect = AssetDefect::create([
                    $assetColumn => $asset->id,
                    $otherAssetColumn => null,
                    'defect_type_id' => $result->defect_type_id,
                    'title' => $result->title_snapshot,
                    'description' => implode("\n\n", $descriptionParts),
                    'status' => 'open',
                    'reported_at' => now(),
                ]);

                $assetDefectId = $defect->id;
            }

            // Preserve checklist-specific information on the occurrence.
            $remarks = 'Checklist result: ' . $result->result_code;

            if ($inspection->isVehicleInspection()) {
                $sides = [];

                if ($result->is_left) {
                    $sides[] = 'Left';
                }

                if ($result->is_right) {
                    $sides[] = 'Right';
                }

                if ($sides) {
                    $remarks .= ' | Affected side(s): '
                        . implode(', ', $sides);
                }
            } else {
                if ($result->is_incorrect) {
                    $remarks .= ' | Crane condition: Incorrect';
                }

                if ($result->is_correct) {
                    $remarks .= ' | Crane condition: Correct';
                }
            }

            if ($result->note) {
                $remarks .= ' | Note: ' . $result->note;
            }

            $defectRemarks[$assetDefectId][] = $remarks;
        }

    /*
    | 3. Create corrective maintenance record
    */

        $maintenance = MaintenanceRecord::create([
            'vehicle_id' => $inspection->isVehicleInspection()
                ? $asset->id
                : null,

            'crane_id' => $inspection->isCraneInspection()
                ? $asset->id
                : null,

            'customer_id' => $inspection->isCraneInspection()
                ? $asset->customer_id
                : null,

            'source_inspection_id' => $inspection->id,

            'title' => 'Corrective Maintenance - '
                . $inspection->inspection_no,

            'description' => 'Generated from inspection '
                . $inspection->inspection_no,

            'type' => MaintenanceType::Corrective,
            'status' => MaintenanceStatus::Pending,
            'reported_at' => now(),

            'service_kilometers' => $inspection->isVehicleInspection()
                ? $inspection->current_kilometers
                : null,

            'notes' => $inspection->remark,
        ]);

    /*
    | 4. Link unique defects to corrective maintenance
    */

        foreach ($defectRemarks as $assetDefectId => $remarks) {
            MaintenanceRecordDefect::create([
                'maintenance_record_id' => $maintenance->id,
                'asset_defect_id' => $assetDefectId,
                'remarks' => implode(
                    "\n",
                    array_unique(array_filter($remarks))
                ) ?: null,
            ]);
        }

        return $maintenance;
    }

    /*
    | Vehicle kilometer validation
    */

    private function validateKilometers(
        Vehicle $vehicle,
        int $inspectionKilometers
    ): void {
        if (
            $vehicle->current_kilometers !== null
            && $inspectionKilometers < $vehicle->current_kilometers
        ) {
            throw ValidationException::withMessages([
                'current_kilometers' => 'The inspection kilometer reading cannot be lower than the vehicle current kilometers.',
            ]);
        }
    }

    private function updateVehicleKilometers(
        Vehicle $vehicle,
        int $inspectionKilometers
    ): void {
        if (
            $vehicle->current_kilometers === null
            || $inspectionKilometers > $vehicle->current_kilometers
        ) {
            $vehicle->update([
                'current_kilometers' => $inspectionKilometers,
            ]);
        }
    }

    /*
    | Load inspection relationships
    */

    private function loadInspection(Inspection $inspection): Inspection
    {
        return $inspection->fresh([
            'vehicle',
            'crane',
            'inspector',
            'findings.defectType',
            'findings.assetDefect',
            'findings.attachments',
            'reviews',
            'checklistResults'
        ]);
    }

    private function validateChecklistCompletion(
        Inspection $inspection,
        ?string $craneType
    ): void {
        $groups = $this->checklistService->getChecklist(
            $inspection->asset_type,
            $craneType,
            $inspection->inspection_type
        );

        $requiredItems = [];

        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                $key = $this->checklistKey(
                    (int) $group['id'],
                    $item['title']
                );

                $requiredItems[$key] = [
                    'defect_type_id' => (int) $group['id'],
                    'title' => $item['title'],
                ];
            }
        }

        // Include historical titles saved on this inspection.
        $savedResults = $inspection->checklistResults()
            ->get()
            ->keyBy(fn($result) => $this->checklistKey(
                (int) $result->defect_type_id,
                $result->title_snapshot
            ));

        foreach ($savedResults as $key => $result) {
            $requiredItems[$key] = [
                'defect_type_id' => (int) $result->defect_type_id,
                'title' => $result->title_snapshot,
            ];
        }

        if (empty($requiredItems)) {
            throw ValidationException::withMessages([
                'checklist_results' =>
                'No checklist items are available for this asset. The inspection cannot be submitted.',
            ]);
        }

        $missing = [];

        foreach ($requiredItems as $key => $item) {
            $result = $savedResults->get($key);

            $allowedResultCodes = $inspection->isCraneInspection()
                ? InspectionChecklistResult::CRANE_RESULT_CODES
                : InspectionChecklistResult::RESULT_CODES;

            if (
                !$result
                || !in_array(
                    $result->result_code,
                    $allowedResultCodes,
                    true
                )
            ) {
                $missing[] = $item['title'];
            }
        }

        if (!empty($missing)) {
            throw ValidationException::withMessages([
                'checklist_results' =>
                'Please complete all checklist items before submitting. '
                    . count($missing)
                    . ' item(s) still need a result.',
            ]);
        }
    }
}
