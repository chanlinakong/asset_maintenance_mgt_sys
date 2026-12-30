<?php

namespace App\Http\Requests;

use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\Crane;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateMaintenanceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maintenance = $this->route('maintenance');

        $isCrane = $maintenance instanceof MaintenanceRecord
            && $maintenance->crane_id !== null;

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

            'status' => [
                'required',
                Rule::enum(MaintenanceStatus::class),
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

            'parts_cost' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'labor_cost' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'other_cost' => [
                'nullable',
                'numeric',
                'min:0',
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
                    ->where(function ($query) use ($maintenance) {
                        $query->where(
                            'vehicle_id',
                            $maintenance?->vehicle_id
                        );
                    }),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $maintenance = $this->route('maintenance');

            if (!$maintenance instanceof MaintenanceRecord) {
                return;
            }

            /*
             * The asset must remain the original asset.
             */
            $requestedVehicleId = $this->input(
                'vehicle_id',
                $maintenance->vehicle_id
            );

            $requestedCraneId = $this->input(
                'crane_id',
                $maintenance->crane_id
            );

            if (
                filled($requestedVehicleId)
                    === filled($requestedCraneId)
            ) {
                $validator->errors()->add(
                    'asset',
                    'A maintenance record must have exactly one assigned vehicle or crane.'
                );
            }

            if (
                (int) ($requestedVehicleId ?? 0)
                    !== (int) ($maintenance->vehicle_id ?? 0)
                || (int) ($requestedCraneId ?? 0)
                    !== (int) ($maintenance->crane_id ?? 0)
            ) {
                $validator->errors()->add(
                    'asset',
                    'The assigned asset cannot be changed after the maintenance record has been created.'
                );
            }

            /*
             * Status transition validation.
             * Do not return early when the status is unchanged.
             */
            $currentStatus = $maintenance->status;

            $newStatus = MaintenanceStatus::tryFrom(
                (string) $this->input('status')
            );

            if (!$newStatus) {
                return;
            }

            if (
                $currentStatus !== $newStatus
                && !$currentStatus->canTransitionTo($newStatus)
            ) {
                $validator->errors()->add(
                    'status',
                    'Maintenance status cannot be changed from '
                    . str($currentStatus->value)
                        ->replace('_', ' ')
                        ->title()
                    . ' to '
                    . str($newStatus->value)
                        ->replace('_', ' ')
                        ->title()
                    . '.'
                );
            }

            $isCrane = $maintenance->crane_id !== null;

            $type = MaintenanceType::tryFrom(
                (string) $this->input('type')
            );

            $scheduleId = $this->input('maintenance_schedule_id');

            /*
             * Crane preventive maintenance does not use vehicle schedules.
             */
            if ($isCrane && $scheduleId) {
                $validator->errors()->add(
                    'maintenance_schedule_id',
                    'Crane maintenance cannot use a vehicle maintenance schedule.'
                );
            }

            /*
             * Vehicle preventive maintenance requires a schedule.
             */
            if (
                !$isCrane
                && $type === MaintenanceType::Preventive
                && !$scheduleId
            ) {
                $validator->errors()->add(
                    'maintenance_schedule_id',
                    'A preventive vehicle maintenance record must have a maintenance schedule.'
                );
            }

            if (
                !$isCrane
                && $type !== MaintenanceType::Preventive
                && $scheduleId
            ) {
                $validator->errors()->add(
                    'maintenance_schedule_id',
                    'Only preventive maintenance records can use a maintenance schedule.'
                );
            }

            /*
             * Vehicle kilometer validation.
             */
            if (
                !$isCrane
                && $this->filled('service_kilometers')
            ) {
                $vehicle = Vehicle::find(
                    $maintenance->vehicle_id
                );

                if (
                    $vehicle
                    && $vehicle->current_kilometers !== null
                    && (int) $this->input('service_kilometers')
                        < $vehicle->current_kilometers
                ) {
                    $validator->errors()->add(
                        'service_kilometers',
                        'Service kilometers cannot be lower than the vehicle current kilometers.'
                    );
                }
            }

            /*
             * Validate kilometer-based preventive maintenance.
             */
            if (
                !$isCrane
                && $type === MaintenanceType::Preventive
                && $scheduleId
                && $newStatus === MaintenanceStatus::Completed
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
            }

            /*
             * Prevent duplicate active records for the same schedule.
             */
            if (
                !$isCrane
                && $type === MaintenanceType::Preventive
                && $scheduleId
            ) {
                $exists = MaintenanceRecord::query()
                    ->where('maintenance_schedule_id', $scheduleId)
                    ->whereIn('status', [
                        MaintenanceStatus::Pending->value,
                        MaintenanceStatus::InProgress->value,
                    ])
                    ->where('id', '!=', $maintenance->id)
                    ->exists();

                if ($exists) {
                    $validator->errors()->add(
                        'maintenance_schedule_id',
                        'This maintenance schedule already has another active maintenance record.'
                    );
                }
            }

            /*
             * Check that a selected crane is still eligible.
             */
            if ($isCrane) {
                $crane = Crane::find($maintenance->crane_id);

                if (
                    $crane
                    && $crane->status === 'out_of_service'
                    && $currentStatus !== MaintenanceStatus::InProgress
                ) {
                    $validator->errors()->add(
                        'crane_id',
                        'This crane is out of service.'
                    );
                }
            }
        });
    }
}
