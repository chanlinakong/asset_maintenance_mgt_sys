<?php

namespace App\Http\Requests;

use App\Enums\InspectionSeverity;
use App\Enums\InspectionType;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(
            'create',
            \App\Models\Inspection::class
        );
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => [
                'required',
                'integer',
                Rule::exists('vehicles', 'id')
                    ->whereNull('deleted_at'),
            ],

            'inspection_date' => [
                'required',
                'date',
            ],

            'current_kilometers' => [
                'required',
                'integer',
                'min:0',
            ],

            'inspection_type' => [
                'required',
                Rule::enum(InspectionType::class),
            ],

            'remark' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'findings' => [
                'nullable',
                'array',
                'max:100',
            ],

            'findings.*.defect_source' => [
                'required',
                Rule::in(['existing', 'new', 'recurrence']),
            ],

            'findings.*.asset_defect_id' => [
                'nullable',
                'integer',
                'exists:asset_defects,id',
            ],

            'findings.*.defect_type_id' => [
                'required',
                'integer',
                'exists:defect_types,id',
            ],

            'findings.*.recurrence_of_defect_id' => [
                'nullable',
                'integer',
                'exists:asset_defects,id',
            ],

            'findings.*.title' => [
                'required',
                'string',
                'max:200',
            ],

            'findings.*.description' => [
                'nullable',
                'string',
            ],

            // Draft findings may not have completed details yet.
            'findings.*.before_description' => [
                'nullable',
                'string',
            ],

            'findings.*.severity' => [
                'nullable',
                Rule::enum(InspectionSeverity::class),
            ],

            'findings.*.inspector_note' => [
                'nullable',
                'string',
            ],

            'findings.*.recommendation' => [
                'nullable',
                'string',
            ],

            'findings.*.requires_maintenance' => [
                'sometimes',
                'boolean',
            ],

            // Maximum five photographs for each finding.
            'findings.*.photos' => [
                'nullable',
                'array',
                'max:5',
            ],

            'findings.*.photos.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $vehicle = Vehicle::query()
                    ->find($this->input('vehicle_id'));

                if (
                    $vehicle
                    && $vehicle->current_kilometers !== null
                    && (int) $this->input('current_kilometers')
                        < (int) $vehicle->current_kilometers
                ) {
                    $validator->errors()->add(
                        'current_kilometers',
                        'The inspection kilometer reading cannot be lower than the vehicle current kilometers.'
                    );
                }

                foreach ($this->input('findings', []) as $index => $finding) {
                    $source = $finding['defect_source'] ?? null;

                    if (
                        $source === 'existing'
                        && empty($finding['asset_defect_id'])
                    ) {
                        $validator->errors()->add(
                            "findings.{$index}.asset_defect_id",
                            'Please select an existing defect.'
                        );
                    }

                    if (
                        $source === 'new'
                        && !empty($finding['asset_defect_id'])
                    ) {
                        $validator->errors()->add(
                            "findings.{$index}.asset_defect_id",
                            'A new finding cannot reference an existing defect.'
                        );
                    }

                    if (
                        $source === 'recurrence'
                        && empty($finding['recurrence_of_defect_id'])
                    ) {
                        $validator->errors()->add(
                            "findings.{$index}.recurrence_of_defect_id",
                            'Please select the previous resolved defect.'
                        );
                    }
                }
            },
        ];
    }
}
