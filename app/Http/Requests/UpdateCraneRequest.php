<?php

namespace App\Http\Requests;

use App\Models\Crane;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCraneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'admin';
    }

    public function rules(): array
    {
        $crane = $this->route('crane');

        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')
                    ->whereNull('deleted_at')
                    ->where(function ($query) use ($crane) {
                        $query->where('is_active', true)
                            ->orWhere('id', $crane->customer_id);
                    }),
            ],

            'crane_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('cranes', 'crane_code')->ignore($crane),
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

            'status' => [
                'required',
                Rule::in([
                    Crane::STATUS_ACTIVE,
                    Crane::STATUS_OUT_OF_SERVICE,
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ];
    }
}
