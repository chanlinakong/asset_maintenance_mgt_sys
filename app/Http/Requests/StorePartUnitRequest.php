<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePartUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('part_units', 'name'),
            ],
            'abbreviation' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('part_units', 'abbreviation'),
            ],
        ];
    }
}