<?php

namespace App\Http\Requests;

use App\Enums\InspectionSeverity;
use App\Enums\InspectionType;
use App\Models\Inspection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $inspection = $this->route('inspection');

        return $inspection instanceof Inspection
            && $this->user()->can('update', $inspection);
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

            'findings.*.id' => [
                'nullable',
                'integer',
                'exists:inspection_findings,id',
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

            // Maximum five newly uploaded photographs per finding.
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
}
