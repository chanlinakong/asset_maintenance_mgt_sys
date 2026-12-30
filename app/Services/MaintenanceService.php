<?php

namespace App\Services;

use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\AssetDefect;
use App\Models\Crane;
use App\Models\MaintenanceAudit;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceRecordDefect;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaintenanceService
{
    public function create(array $data): MaintenanceRecord
    {
        return DB::transaction(function () use ($data) {
            $defectIds = $data['defect_ids'] ?? [];
            $newDefects = $data['new_defects'] ?? [];

            unset($data['defect_ids'], $data['new_defects']);

            $vehicleId = $data['vehicle_id'] ?? null;
            $craneId = $data['crane_id'] ?? null;

            $this->validateAssetSelection($vehicleId, $craneId);


            if ($craneId && !empty($data['maintenance_schedule_id'])) {
                throw ValidationException::withMessages([
                    'maintenance_schedule_id' => 'Crane maintenance cannot use a vehicle maintenance schedule.',
                ]);
            }


            // Lock the selected asset and confirm it exists.
            $this->lockAsset($vehicleId, $craneId);

            // Existing defects must belong to this exact asset.
            $this->validateDefectsBelongToAsset(
                $defectIds,
                $vehicleId,
                $craneId
            );

            $data['parts_cost'] = $data['parts_cost'] ?? 0;
            $data['labor_cost'] = $data['labor_cost'] ?? 0;
            $data['other_cost'] = $data['other_cost'] ?? 0;

            $data['cost'] = $this->calculateTotalCost(
                $data['parts_cost'],
                $data['labor_cost'],
                $data['other_cost']
            );

            $maintenance = MaintenanceRecord::create($data);

            // Link existing defects.
            foreach ($defectIds as $defectId) {
                MaintenanceRecordDefect::create([
                    'maintenance_record_id' => $maintenance->id,
                    'asset_defect_id' => $defectId,
                ]);
            }

            // Create new defects against the correct asset.
            foreach ($newDefects as $newDefectData) {
                $defect = AssetDefect::create([
                    'vehicle_id' => $vehicleId,
                    'crane_id' => $craneId,
                    'defect_type_id' => $newDefectData['defect_type_id'],
                    'title' => $newDefectData['title'],
                    'description' => $newDefectData['description'] ?? null,
                    'status' => 'open',
                    'reported_at' => now(),
                ]);

                MaintenanceRecordDefect::create([
                    'maintenance_record_id' => $maintenance->id,
                    'asset_defect_id' => $defect->id,
                ]);
            }

            $this->loadMaintenanceAsset($maintenance);
            $this->syncMaintenanceAssetStatus($maintenance);

            MaintenanceAudit::create([
                'maintenance_record_id' => $maintenance->id,
                'user_id' => Auth::id(),
                'action' => 'created',
                'old_status' => null,
                'new_status' => $maintenance->status->value,
                'description' => 'Maintenance record created.',
            ]);

            return $maintenance;
        });
    }

    public function update(
        MaintenanceRecord $maintenance,
        array $data
    ): MaintenanceRecord {
        return DB::transaction(function () use ($maintenance, $data) {
            $lockedMaintenance = MaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($maintenance->id);

            /*
             * An asset cannot be changed after a maintenance record has
             * been created. Its defects, visits, and repair history belong
             * to that original asset.
             */
            $requestedVehicleId = $data['vehicle_id']
                ?? $lockedMaintenance->vehicle_id;

            $requestedCraneId = $data['crane_id']
                ?? $lockedMaintenance->crane_id;

            $this->validateAssetSelection(
                $requestedVehicleId,
                $requestedCraneId
            );

            if (
                (int) ($requestedVehicleId ?? 0)
                !== (int) ($lockedMaintenance->vehicle_id ?? 0)
                || (int) ($requestedCraneId ?? 0)
                !== (int) ($lockedMaintenance->crane_id ?? 0)
            ) {
                throw ValidationException::withMessages([
                    'asset' => 'The assigned asset cannot be changed after the maintenance record has been created.',
                ]);
            }

            unset($data['vehicle_id'], $data['crane_id']);

            $requestedStatus = $data['status'] ?? $lockedMaintenance->status;

            $requestedStatusValue = $requestedStatus instanceof MaintenanceStatus
                ? $requestedStatus->value
                : $requestedStatus;

            // Validate completion requirements.
            if ($requestedStatusValue === MaintenanceStatus::Completed->value) {
                $hasActiveVisit = $lockedMaintenance->visits()
                    ->where('status', 'in_progress')
                    ->exists();

                if ($hasActiveVisit) {
                    throw ValidationException::withMessages([
                        'status' => 'Cannot complete maintenance while a visit is still in progress. Please complete all active visits first.',
                    ]);
                }

                $hasUnresolvedDefects = $lockedMaintenance->recordDefects()
                    ->where(function ($query) {
                        $query->whereNull('repair_outcome')
                            ->orWhere('repair_outcome', '!=', 'resolved');
                    })
                    ->exists();

                if ($hasUnresolvedDefects) {
                    throw ValidationException::withMessages([
                        'status' => 'Cannot complete maintenance. Please resolve all outstanding defects first.',
                    ]);
                }
            }

            // Preserve existing cost values when a field is omitted.
            $partsCost = $data['parts_cost']
                ?? $lockedMaintenance->parts_cost
                ?? 0;

            $laborCost = $data['labor_cost']
                ?? $lockedMaintenance->labor_cost
                ?? 0;

            $otherCost = $data['other_cost']
                ?? $lockedMaintenance->other_cost
                ?? 0;

            $data['parts_cost'] = $partsCost;
            $data['labor_cost'] = $laborCost;
            $data['other_cost'] = $otherCost;

            $data['cost'] = $this->calculateTotalCost(
                $partsCost,
                $laborCost,
                $otherCost
            );

            $oldStatus = $lockedMaintenance->status;

            $lockedMaintenance->update($data);

            $lockedMaintenance->load([
                'vehicle',
                'crane',
                'maintenanceSchedule',
            ]);

            $newStatus = $lockedMaintenance->status;

            // Only vehicle maintenance updates vehicle kilometers.
            if (
                $newStatus === MaintenanceStatus::Completed
                && $lockedMaintenance->vehicle
                && $lockedMaintenance->service_kilometers !== null
                && (
                    $lockedMaintenance->vehicle->current_kilometers === null
                    || $lockedMaintenance->service_kilometers
                    > $lockedMaintenance->vehicle->current_kilometers
                )
            ) {
                $lockedMaintenance->vehicle->update([
                    'current_kilometers' => $lockedMaintenance->service_kilometers,
                ]);
            }

            $this->syncMaintenanceAssetStatus($lockedMaintenance);

            // Preventive schedules remain vehicle-specific.
            if (
                $oldStatus !== MaintenanceStatus::Completed
                && $newStatus === MaintenanceStatus::Completed
                && $lockedMaintenance->type === MaintenanceType::Preventive
                && $lockedMaintenance->maintenanceSchedule
            ) {
                $lockedMaintenance->maintenanceSchedule->markServiced(
                    $lockedMaintenance->completed_at,
                    $lockedMaintenance->service_kilometers
                );
            }

            if ($oldStatus !== $newStatus) {
                MaintenanceAudit::create([
                    'maintenance_record_id' => $lockedMaintenance->id,
                    'user_id' => Auth::id(),
                    'action' => 'status_changed',
                    'old_status' => $oldStatus->value,
                    'new_status' => $newStatus->value,
                    'description' => 'Maintenance status changed.',
                ]);
            }

            return $lockedMaintenance->fresh([
                'vehicle',
                'crane',
                'maintenanceSchedule',
            ]);
        });
    }

    public function delete(MaintenanceRecord $maintenance): void
    {
        DB::transaction(function () use ($maintenance) {
            $lockedMaintenance = MaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($maintenance->id);

            $this->loadMaintenanceAsset($lockedMaintenance);

            $lockedMaintenance->delete();

            $this->syncMaintenanceAssetStatus($lockedMaintenance);
        });
    }

    private function validateAssetSelection(
        mixed $vehicleId,
        mixed $craneId
    ): void {
        $hasVehicle = filled($vehicleId);
        $hasCrane = filled($craneId);

        if ($hasVehicle === $hasCrane) {
            throw ValidationException::withMessages([
                'asset' => 'Select exactly one vehicle or crane for this maintenance record.',
            ]);
        }
    }

    private function lockAsset(
        mixed $vehicleId,
        mixed $craneId
    ): void {
        if ($vehicleId) {
            Vehicle::query()
                ->lockForUpdate()
                ->findOrFail($vehicleId);

            return;
        }

        Crane::query()
            ->lockForUpdate()
            ->findOrFail($craneId);
    }


    private function validateDefectsBelongToAsset(
        array $defectIds,
        mixed $vehicleId,
        mixed $craneId
    ): void {
        if (empty($defectIds)) {
            return;
        }

        $assetColumn = filled($vehicleId)
            ? 'vehicle_id'
            : 'crane_id';

        $assetId = $vehicleId ?: $craneId;

        $uniqueDefectIds = array_unique(
            array_map('intval', $defectIds)
        );

        $validDefectIds = AssetDefect::query()
            ->whereIn('id', $uniqueDefectIds)
            ->where($assetColumn, $assetId)
            ->whereIn('status', ['open', 'in_progress'])
            ->whereDoesntHave(
                'maintenanceRecordDefects',
                function ($query) {
                    $query->whereHas(
                        'maintenanceRecord',
                        function ($maintenanceQuery) {
                            $maintenanceQuery->whereIn('status', [
                                MaintenanceStatus::Pending->value,
                                MaintenanceStatus::InProgress->value,
                            ]);
                        }
                    );
                }
            )
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();

        if (
            count($validDefectIds) !== count($uniqueDefectIds)
            || count($uniqueDefectIds) !== count($defectIds)
        ) {
            throw ValidationException::withMessages([
                'defect_ids' => 'One or more selected defects do not belong to the selected asset, are already resolved, or are being handled by another active maintenance record.',
            ]);
        }
    }


    private function calculateTotalCost(
        mixed $partsCost,
        mixed $laborCost,
        mixed $otherCost
    ): float {
        return (float) $partsCost
            + (float) $laborCost
            + (float) $otherCost;
    }

    private function syncMaintenanceAssetStatus(
        MaintenanceRecord $maintenance
    ): void {
        if ($maintenance->vehicle_id) {
            $maintenance->vehicle?->syncMaintenanceStatus();

            return;
        }

        if ($maintenance->crane_id) {
            $maintenance->crane?->syncMaintenanceStatus();

            return;
        }

        throw ValidationException::withMessages([
            'asset' => 'This maintenance record has no assigned asset.',
        ]);
    }

    private function loadMaintenanceAsset(
        MaintenanceRecord $maintenance
    ): MaintenanceRecord {
        return $maintenance->load([
            'vehicle',
            'crane',
        ]);
    }
}
