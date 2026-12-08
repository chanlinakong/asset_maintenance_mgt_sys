<?php

namespace App\Services;

use App\Enums\InspectionDecision;
use App\Enums\InspectionStatus;
use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\AssetDefect;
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

// This service will handle:
// - Creating and updating drafts.
// - Checking the selected vehicle and defects.
// - Creating new defect records only when an inspection is submitted.
// - Creating recurrence records without reopening resolved defects.
// - Recording review history.
// - Generating corrective maintenance when required.
class InspectionService
{
    public function __construct(
        private readonly InspectionNumberService $numberService
    ) {
    }

    public function createDraft(array $data, User $user): Inspection
    {
        return DB::transaction(function () use ($data, $user) {
            $vehicle = $this->lockVehicle($data['vehicle_id']);

            $this->validateKilometers(
                $vehicle,
                (int) $data['current_kilometers']
            );

            $inspection = Inspection::create([
                'inspection_no' => $this->numberService->generate(),
                'vehicle_id' => $vehicle->id,
                'inspected_by' => $user->id,
                'inspection_date' => $data['inspection_date'],
                'current_kilometers' => $data['current_kilometers'],
                'inspection_type' => $data['inspection_type'],
                'status' => InspectionStatus::Draft,
                'remark' => $data['remark'] ?? null,
            ]);

            $this->syncFindings(
                $inspection,
                $data['findings'] ?? [],
                $vehicle
            );

            return $inspection->load([
                'vehicle',
                'inspector',
                'findings.defectType',
                'findings.attachments',
            ]);
        });
    }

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

            $vehicle = $this->lockVehicle($data['vehicle_id']);

            $this->validateKilometers(
                $vehicle,
                (int) $data['current_kilometers']
            );

            $inspection->update([
                'vehicle_id' => $vehicle->id,
                'inspection_date' => $data['inspection_date'],
                'current_kilometers' => $data['current_kilometers'],
                'inspection_type' => $data['inspection_type'],
                'remark' => $data['remark'] ?? null,
            ]);

            $this->syncFindings(
                $inspection,
                $data['findings'] ?? [],
                $vehicle
            );

            return $inspection->load([
                'vehicle',
                'inspector',
                'findings.defectType',
                'findings.attachments',
            ]);
        });
    }

    //materializeFinding() creates the actual asset_defects records for new and recurrence findings and links them to their inspection findings.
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

            $vehicle = $this->lockVehicle($inspection->vehicle_id);

            $this->validateKilometers(
                $vehicle,
                (int) $inspection->current_kilometers
            );

            $findings = $inspection->findings()
                ->with(['defectType', 'assetDefect', 'previousDefect'])
                ->get();

            foreach ($findings as $finding) {
                $this->materializeFinding($finding, $vehicle);
            }

            $this->updateVehicleKilometers(
                $vehicle,
                (int) $inspection->current_kilometers
            );

            $inspection->update([
                'status' => InspectionStatus::Submitted,
            ]);

            return $inspection->fresh([
                'vehicle',
                'inspector',
                'findings.defectType',
                'findings.assetDefect',
                'findings.attachments',
                'reviews',
            ]);
        });
    }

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
                'inspector',
                'findings.defectType',
                'findings.assetDefect',
                'findings.attachments',
                'reviews.reviewer',
                'maintenanceRecord',
            ]);
        });
    }

    private function syncFindings(
        Inspection $inspection,
        array $findings,
        Vehicle $vehicle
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

                $attributes = $this->findingAttributes($data, $vehicle);

                // Preserve an already-created defect when editing a returned inspection.
                if (
                    in_array($finding->defect_source, ['new', 'recurrence'], true)
                    && $finding->asset_defect_id
                ) {
                    $attributes['asset_defect_id'] = $finding->asset_defect_id;
                    $attributes['recurrence_of_defect_id'] = $finding->recurrence_of_defect_id;
                }

                $finding->update($attributes);
            } else {
                $finding = $inspection->findings()->create(
                    $this->findingAttributes($data, $vehicle)
                );
            }
            //This prevents duplicate defects when a returned inspection is resubmitted.

            $keepIds[] = $finding->id;
        }

        $inspection->findings()
            ->whereNotIn('id', $keepIds ?: [0])
            ->delete();
    }

    private function findingAttributes(
        array $data,
        Vehicle $vehicle
    ): array {
        $source = $data['defect_source'];

        $assetDefectId = null;
        $recurrenceId = null;

        if ($source === 'existing') {
            $defect = AssetDefect::query()
                ->whereKey($data['asset_defect_id'])
                ->where('vehicle_id', $vehicle->id)
                ->whereIn('status', ['open', 'in_progress'])
                ->first();

            if (!$defect) {
                throw ValidationException::withMessages([
                    'findings' => 'The selected existing defect is unavailable for this vehicle.',
                ]);
            }

            $assetDefectId = $defect->id;
        }

        if ($source === 'recurrence') {
            $previous = AssetDefect::query()
                ->whereKey($data['recurrence_of_defect_id'])
                ->where('vehicle_id', $vehicle->id)
                ->where('status', 'resolved')
                ->first();

            if (!$previous) {
                throw ValidationException::withMessages([
                    'findings' => 'The previous defect must be a resolved defect belonging to this vehicle.',
                ]);
            }

            $recurrenceId = $previous->id;
        }

        $defectType = DefectType::query()
            ->whereKey($data['defect_type_id'])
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
            'before_description' => $data['before_description'],
            'severity' => $data['severity'],
            'inspector_note' => $data['inspector_note'] ?? null,
            'recommendation' => $data['recommendation'] ?? null,
            'requires_maintenance' => (bool) (
                $data['requires_maintenance'] ?? false
            ),
        ];
    }

    private function materializeFinding(
        InspectionFinding $finding,
        Vehicle $vehicle
    ): void {
        if ($finding->asset_defect_id) {
            $defect = AssetDefect::query()
                ->whereKey($finding->asset_defect_id)
                ->where('vehicle_id', $vehicle->id)
                ->whereIn('status', ['open', 'in_progress'])
                ->first();

            if (!$defect) {
                throw ValidationException::withMessages([
                    'findings' => 'An existing defect is no longer available.',
                ]);
            }

            return;
        }

        $attributes = [
            'vehicle_id' => $vehicle->id,
            'defect_type_id' => $finding->defect_type_id,
            'title' => $finding->title,
            'description' => $finding->description,
            'status' => 'open',
            'reported_at' => now(),
        ];

        if ($finding->defect_source === 'recurrence') {
            $previous = AssetDefect::query()
                ->whereKey($finding->recurrence_of_defect_id)
                ->where('vehicle_id', $vehicle->id)
                ->where('status', 'resolved')
                ->first();

            if (!$previous) {
                throw ValidationException::withMessages([
                    'findings' => 'The previous resolved defect is no longer available.',
                ]);
            }

            $attributes['recurrence_of_defect_id'] = $previous->id;
        }

        $defect = AssetDefect::create($attributes);

        $finding->update([
            'asset_defect_id' => $defect->id,
        ]);
    }

    private function createCorrectiveMaintenance(
        Inspection $inspection
    ): MaintenanceRecord {
        $existing = MaintenanceRecord::query()
            ->where('source_inspection_id', $inspection->id)
            ->first();

        if ($existing) {
            throw ValidationException::withMessages([
                'decision' => 'Corrective maintenance has already been created for this inspection.',
            ]);
        }

        $findings = $inspection->findings()
            ->where('requires_maintenance', true)
            ->get();

        if ($findings->isEmpty()) {
            throw ValidationException::withMessages([
                'decision' => 'Select at least one finding that requires maintenance before choosing this decision.',
            ]);
        }

        foreach ($findings as $finding) {
            $this->materializeFinding(
                $finding,
                $inspection->vehicle
            );
        }

        $maintenance = MaintenanceRecord::create([
            'vehicle_id' => $inspection->vehicle_id,
            'source_inspection_id' => $inspection->id,
            'title' => 'Corrective Maintenance - ' . $inspection->inspection_no,
            'description' => 'Generated from inspection ' . $inspection->inspection_no,
            'type' => MaintenanceType::Corrective,
            'status' => MaintenanceStatus::Pending,
            'reported_at' => now(),
            'service_kilometers' => $inspection->current_kilometers,
            'notes' => $inspection->remark,
        ]);

        foreach ($findings as $finding) {
            if (!$finding->asset_defect_id) {
                throw ValidationException::withMessages([
                    'findings' => 'A maintenance finding could not be linked to its defect.',
                ]);
            }

            MaintenanceRecordDefect::create([
                'maintenance_record_id' => $maintenance->id,
                'asset_defect_id' => $finding->asset_defect_id,
                'remarks' => $finding->before_description,
            ]);
        }

        return $maintenance;
    }

    private function lockVehicle(int $vehicleId): Vehicle
    {
        return Vehicle::query()
            ->whereKey($vehicleId)
            ->lockForUpdate()
            ->firstOrFail();
    }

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
}
