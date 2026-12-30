<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePartCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category = $this->route('part_category');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('part_categories', 'name')
                    ->ignore($category?->id),
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }
}