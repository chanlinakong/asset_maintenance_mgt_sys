<?php

namespace App\Http\Requests;

use App\Enums\InspectionSeverity;
use App\Enums\InspectionType;
use App\Models\Crane;
use App\Models\Inspection;
use App\Models\InspectionChecklistResult;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $inspection = $this->route('inspection');

        return $inspection instanceof Inspection
            && ($this->user()?->can('update', $inspection) ?? false);
    }

    public function rules(): array
    {
        $inspection = $this->route('inspection');

        if (! $inspection instanceof Inspection) {
            return [];
        }

        // Do not rely on the submitted asset_type when updating.
        $assetType = $inspection->asset_type;

        $resultCodes = $assetType === Inspection::ASSET_TYPE_CRANE
            ? InspectionChecklistResult::CRANE_RESULT_CODES
            : InspectionChecklistResult::RESULT_CODES;

        $craneType = $this->input('crane_type');

        return [
            'asset_type' => [
                'required',
                Rule::in([$assetType]),
            ],

            'vehicle_id' => [
                'required_if:asset_type,' . Inspection::ASSET_TYPE_VEHICLE,
                'prohibited_if:asset_type,' . Inspection::ASSET_TYPE_CRANE,
                'nullable',
                'integer',
                Rule::exists('vehicles', 'id')->whereNull('deleted_at'),
            ],

            'crane_id' => [
                'required_if:asset_type,' . Inspection::ASSET_TYPE_CRANE,
                'prohibited_if:asset_type,' . Inspection::ASSET_TYPE_VEHICLE,
                'nullable',
                'integer',
                Rule::exists('cranes', 'id')
                    ->whereNull('deleted_at')
                    ->when(
                        in_array($craneType, Crane::CRANE_TYPES, true),
                        fn($rule) => $rule->where('crane_type', $craneType)
                    ),
            ],

            'crane_type' => [
                'required_if:asset_type,' . Inspection::ASSET_TYPE_CRANE,
                'prohibited_if:asset_type,' . Inspection::ASSET_TYPE_VEHICLE,
                'nullable',
                Rule::in(Crane::CRANE_TYPES),
            ],

            'inspection_date' => [
                'required',
                'date',
            ],

            'current_kilometers' => [
                'required_if:asset_type,' . Inspection::ASSET_TYPE_VEHICLE,
                'prohibited_if:asset_type,' . Inspection::ASSET_TYPE_CRANE,
                'nullable',
                'integer',
                'min:0',
            ],

            'inspection_type' => [
                'required',
                Rule::enum(InspectionType::class),
                ...(
                    $assetType === Inspection::ASSET_TYPE_CRANE
                    ? [Rule::in([$inspection->inspection_type])]
                    : []
                ),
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
                Rule::exists('defect_types', 'id')
                    ->where('is_active', true),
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

            'checklist_results' => [
                'nullable',
                'array',
                'max:500',
            ],

            'checklist_results.*.defect_type_id' => [
                'required',
                'integer',
                Rule::exists('defect_types', 'id'),
            ],

            'checklist_results.*.title_snapshot' => [
                'required',
                'string',
                'max:200',
            ],

            'checklist_results.*.result_code' => [
                'required_if:submit_for_review,1',
                'nullable',
                Rule::in($resultCodes),
            ],

            // Vehicle checklist responses
            'checklist_results.*.is_left' => [
                'sometimes',
                'boolean',
            ],

            'checklist_results.*.is_right' => [
                'sometimes',
                'boolean',
            ],

            // Crane checklist responses
            'checklist_results.*.is_correct' => [
                'sometimes',
                'boolean',
            ],

            'checklist_results.*.is_incorrect' => [
                'sometimes',
                'boolean',
            ],

            'checklist_results.*.note' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $findings = $this->input('findings', []);

                if (! is_array($findings)) {
                    return;
                }

                foreach ($findings as $index => $finding) {
                    if (! is_array($finding)) {
                        continue;
                    }

                    $source = $finding['defect_source'] ?? null;
                    $assetDefectId = $finding['asset_defect_id'] ?? null;
                    $recurrenceId = $finding['recurrence_of_defect_id'] ?? null;

                    if ($source === 'existing' && empty($assetDefectId)) {
                        $validator->errors()->add(
                            "findings.{$index}.asset_defect_id",
                            'Please select an existing defect.'
                        );
                    }

                    if ($source === 'existing' && ! empty($recurrenceId)) {
                        $validator->errors()->add(
                            "findings.{$index}.recurrence_of_defect_id",
                            'An existing finding cannot also reference a recurrence.'
                        );
                    }

                    if (
                        $source === 'new'
                        && (! empty($assetDefectId) || ! empty($recurrenceId))
                    ) {
                        $validator->errors()->add(
                            "findings.{$index}.defect_source",
                            'A new finding cannot reference an existing or previous defect.'
                        );
                    }

                    if ($source === 'recurrence' && empty($recurrenceId)) {
                        $validator->errors()->add(
                            "findings.{$index}.recurrence_of_defect_id",
                            'Please select the previous resolved defect.'
                        );
                    }

                    if ($source === 'recurrence' && ! empty($assetDefectId)) {
                        $validator->errors()->add(
                            "findings.{$index}.asset_defect_id",
                            'A recurrence must reference the previous defect, not an existing active defect.'
                        );
                    }
                }
                $checklistResults = $this->input('checklist_results', []);

                if (! is_array($checklistResults)) {
                    return;
                }

                if ($this->input('asset_type') !== Inspection::ASSET_TYPE_CRANE) {
                    return;
                }

                foreach ($checklistResults as $index => $result) {
                    if (! is_array($result)) {
                        continue;
                    }

                    if (
                        ! empty($result['is_correct']) &&
                        ! empty($result['is_incorrect'])
                    ) {
                        $validator->errors()->add(
                            "checklist_results.{$index}.is_incorrect",
                            'A checklist item cannot be both Correct and Incorrect.'
                        );
                    }
                }
            },
        ];
    }
}
