<?php

namespace App\Http\Requests;

use App\Enums\InspectionDecision;
use App\Models\Inspection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $inspection = $this->route('inspection');

        return $inspection instanceof Inspection
            && $this->user()->can('review', $inspection);
    }

    public function rules(): array
    {
        return [
            'decision' => [
                'required',
                Rule::enum(InspectionDecision::class),
            ],

            'remark' => [
                Rule::requiredIf(
                    $this->input('decision') === 'returned'
                ),
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }
}
