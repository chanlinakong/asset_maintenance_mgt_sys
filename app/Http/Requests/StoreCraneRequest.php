<?php

namespace App\Http\Requests;

use App\Models\Crane;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCraneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'admin';
    }

    public function rules(): array
    {
        return [
            'customer_id' => [
                'nullable',
                'required_if:ownership_type,customer',
                'prohibited_if:ownership_type,internal',
                'integer',
                Rule::exists('customers', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true),
            ],

            'crane_code' => [
                'required',
                'string',
                'max:50',
                'unique:cranes,crane_code',
            ],

            'crane_type' => [
                'required',
                Rule::in(Crane::CRANE_TYPES),
            ],

            'crane_name' => [
                'nullable',
                'string',
                'max:150',
            ],

            'manufacturer' => [
                'nullable',
                'string',
                'max:100',
            ],

            'model' => [
                'nullable',
                'string',
                'max:100',
            ],

            'serial_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'installation_date' => [
                'nullable',
                'date',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ];
    }
}
