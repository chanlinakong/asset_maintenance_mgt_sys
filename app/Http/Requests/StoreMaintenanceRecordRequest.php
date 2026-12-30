<?php

namespace App\Http\Requests;

use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Enums\VehicleStatus;
use App\Models\AssetDefect;
use App\Models\Crane;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMaintenanceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isCrane = $this->filled('crane_id');

        return [
            'vehicle_id' => [
                'nullable',
                'integer',
                'exists:vehicles,id',
            ],

            'crane_id' => [
                'nullable',
                'integer',
                'exists:cranes,id',
            ],

            'title' => [
                'required',
                'string',
                'max:150',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'type' => [
                'required',
                Rule::enum(MaintenanceType::class),
            ],

            'reported_at' => [
                'required',
                'date',
            ],

            'started_at' => [
                'nullable',
                'date',
                'after_or_equal:reported_at',
                'required_if:status,in_progress,completed',
                'prohibited_if:status,pending,cancelled',
            ],

            'completed_at' => [
                'nullable',
                'date',
                'after_or_equal:started_at',
                'required_if:status,completed',
                'prohibited_if:status,pending,cancelled',
            ],

            'service_kilometers' => [
                Rule::prohibitedIf(fn () => $isCrane),
                'nullable',
                'integer',
                'min:0',
            ],

            'service_provider' => [
                'nullable',
                'string',
                'max:150',
            ],

            'notes' => [
                'nullable',
                'string',
            ],

            'maintenance_schedule_id' => [
                Rule::prohibitedIf(fn () => $isCrane),

                Rule::requiredIf(
                    fn () =>
                        !$isCrane
                        && $this->input('type')
                            === MaintenanceType::Preventive->value
                ),

                'nullable',
                'integer',

                Rule::exists('maintenance_schedules', 'id')
                    ->where(function ($query) {
                        $query
                            ->where('vehicle_id', $this->input('vehicle_id'))
                            ->where('is_active', true);
                    }),
            ],

            'defect_ids' => [
                'nullable',
                'array',

                Rule::prohibitedIf(
                    fn () => !in_array(
                        $this->input('type'),
                        [
                            MaintenanceType::Corrective->value,
                            MaintenanceType::Inspection->value,
                        ],
                        true
                    )
                ),
            ],

            'defect_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:asset_defects,id',
            ],

            'new_defects' => [
                'nullable',
                'array',
                'max:20',

                Rule::prohibitedIf(
                    fn () => !in_array(
                        $this->input('type'),
                        [
                            MaintenanceType::Corrective->value,
                            MaintenanceType::Inspection->value,
                        ],
                        true
                    )
                ),
            ],

            'new_defects.*.defect_type_id' => [
                'required',
                'integer',
                Rule::exists('defect_types', 'id')
                    ->where('is_active', true),
            ],

            'new_defects.*.title' => [
                'required',
                'string',
                'max:200',
            ],

            'new_defects.*.description' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $vehicleId = $this->input('vehicle_id');
            $craneId = $this->input('crane_id');

            /*
             * Exactly one asset must be selected.
             */
            if (filled($vehicleId) === filled($craneId)) {
                $validator->errors()->add(
                    'asset',
                    'Select exactly one vehicle or crane.'
                );

                return;
            }

            /*
             * Validate the selected asset's operational status.
             */
            if (filled($vehicleId)) {
                $vehicle = Vehicle::find($vehicleId);

                if (
                    $vehicle
                    && $vehicle->status === VehicleStatus::OutOfService
                ) {
                    $validator->errors()->add(
                        'vehicle_id',
                        'Maintenance cannot be created for a vehicle that is out of service.'
                    );
                }
            }

            if (filled($craneId)) {
                $crane = Crane::find($craneId);

                if (
                    $crane
                    && $crane->status === 'out_of_service'
                ) {
                    $validator->errors()->add(
                        'crane_id',
                        'Maintenance cannot be created for a crane that is out of service.'
                    );
                }
            }

            /*
             * Validate existing defects against the selected asset.
             */
            $type = MaintenanceType::tryFrom(
                (string) $this->input('type')
            );

            $allowsDefects = in_array(
                $type,
                [
                    MaintenanceType::Corrective,
                    MaintenanceType::Inspection,
                ],
                true
            );

            $defectIds = $this->input('defect_ids', []);

            if (
                $allowsDefects
                && is_array($defectIds)
                && count($defectIds) > 0
            ) {
                $assetColumn = filled($vehicleId)
                    ? 'vehicle_id'
                    : 'crane_id';

                $assetId = $vehicleId ?: $craneId;

                $validDefectIds = AssetDefect::query()
                    ->whereIn('id', $defectIds)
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
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $submittedIds = array_map('intval', $defectIds);

                if (
                    array_diff(
                        $submittedIds,
                        $validDefectIds
                    )
                ) {
                    $validator->errors()->add(
                        'defect_ids',
                        'One or more selected defects do not belong to the selected asset, are already resolved, or are being handled by another active maintenance record.'
                    );
                }
            }

            /*
             * Vehicle kilometer validation.
             */
            if (
                filled($vehicleId)
                && $this->filled('service_kilometers')
            ) {
                $vehicle = Vehicle::find($vehicleId);

                if (
                    $vehicle
                    && $vehicle->current_kilometers !== null
                    && (int) $this->input('service_kilometers')
                        < $vehicle->current_kilometers
                ) {
                    $validator->errors()->add(
                        'service_kilometers',
                        'Service kilometers cannot be lower than the vehicle current kilometer reading.'
                    );
                }
            }

            /*
             * Validate supplied status dates, if status is provided.
             * The controller currently sets new records to Pending.
             */
            if ($this->filled('status')) {
                $status = MaintenanceStatus::tryFrom(
                    (string) $this->input('status')
                );

                if (!$status) {
                    return;
                }

                $startedAt = $this->input('started_at');
                $completedAt = $this->input('completed_at');

                if (
                    $status === MaintenanceStatus::Pending
                    && ($startedAt || $completedAt)
                ) {
                    $validator->errors()->add(
                        'status',
                        'Pending maintenance cannot have start or completion dates.'
                    );
                }

                if (
                    $status === MaintenanceStatus::InProgress
                    && $completedAt
                ) {
                    $validator->errors()->add(
                        'completed_at',
                        'An in-progress maintenance cannot have a completion date.'
                    );
                }

                if (
                    $status === MaintenanceStatus::Cancelled
                    && ($startedAt || $completedAt)
                ) {
                    $validator->errors()->add(
                        'status',
                        'Cancelled maintenance cannot have start or completion dates.'
                    );
                }
            }

            /*
             * Prevent duplicate active preventive maintenance records.
             * Preventive schedules are currently vehicle-only.
             */
            $scheduleId = $this->input('maintenance_schedule_id');

            if (
                $type === MaintenanceType::Preventive
                && $scheduleId
                && filled($vehicleId)
            ) {
                $schedule = MaintenanceSchedule::find($scheduleId);

                if (
                    $schedule
                    && $schedule->interval_kilometers
                    && !$this->filled('service_kilometers')
                ) {
                    $validator->errors()->add(
                        'service_kilometers',
                        'Service kilometers are required for this kilometer-based preventive maintenance.'
                    );
                }

                $exists = MaintenanceRecord::query()
                    ->where('maintenance_schedule_id', $scheduleId)
                    ->whereIn('status', [
                        MaintenanceStatus::Pending->value,
                        MaintenanceStatus::InProgress->value,
                    ])
                    ->exists();

                if ($exists) {
                    $validator->errors()->add(
                        'maintenance_schedule_id',
                        'This maintenance schedule already has an active maintenance record.'
                    );
                }
            }
        });
    }
}
