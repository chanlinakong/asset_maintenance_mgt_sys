<?php

namespace App\Http\Requests;

use App\Models\InventoryTransaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInventoryTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof InventoryTransaction
            && ($this->user()?->can('update', $transaction) ?? false);
    }

    public function rules(): array
    {
        $type = $this->route('transaction')?->transaction_type;

        $isTransfer = $type === InventoryTransaction::TYPE_TRANSFER;
        $isReturn = $type === InventoryTransaction::TYPE_RETURN;
        $isAdjustment = $type === InventoryTransaction::TYPE_ADJUSTMENT;
        $isReceipt = $type === InventoryTransaction::TYPE_RECEIPT;

        return [
            // Transaction type cannot be changed during an update.
            'transaction_type' => ['prohibited'],

            'warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'related_warehouse_id' => Rule::when(
                $isTransfer,
                [
                    'required',
                    'integer',
                    'different:warehouse_id',
                    Rule::exists('warehouses', 'id')
                        ->where('is_active', true)
                        ->whereNull('deleted_at'),
                ],
                ['prohibited']
            ),

            'transaction_date' => ['required', 'date'],

            'reference_number' => ['nullable', 'string', 'max:100'],

            'notes' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],

            'items.*.part_id' => [
                'required',
                'integer',
                Rule::exists('parts', 'id')
                    ->where('is_active', true)
                    ->where('is_stock_tracked', true),
            ],

            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'regex:/^\d+(\.\d{1,3})?$/',
            ],

            'items.*.unit_cost' => [
                'nullable',
                'numeric',
                'min:0',
                'decimal:0,2',
                function ($attribute, $value, $fail) use (
                    $type,
                    $isReceipt,
                    $isAdjustment
                ) {
                    preg_match(
                        '/items\.(\d+)\.unit_cost/',
                        $attribute,
                        $matches
                    );

                    $index = $matches[1] ?? null;

                    $direction = $index !== null
                        ? $this->input("items.{$index}.adjustment_direction")
                        : null;

                    $required = $isReceipt || (
                        $isAdjustment && $direction === 'increase'
                    );

                    if ($required && ($value === null || $value === '')) {
                        $fail('A unit cost is required for this item.');
                    }

                    if (!$required && $value !== null && $value !== '') {
                        $fail('Unit cost is not accepted for this item.');
                    }
                },
            ],

            'items.*.related_transaction_item_id' => Rule::when(
                $isReturn,
                [
                    'required',
                    'integer',
                    'exists:inventory_transaction_items,id',
                ],
                ['prohibited']
            ),

            'items.*.adjustment_direction' => Rule::when(
                $isAdjustment,
                ['required', Rule::in(['increase', 'decrease'])],
                ['prohibited']
            ),

            'items.*.adjustment_reason' => Rule::when(
                $isAdjustment,
                ['required', 'string', 'max:100'],
                ['prohibited']
            ),

            'items.*.notes' => ['nullable', 'string'],

            // System-managed fields are never editable.
            'transaction_number' => ['prohibited'],
            'status' => ['prohibited'],
            'created_by' => ['prohibited'],
            'posted_by' => ['prohibited'],
            'posted_at' => ['prohibited'],
            'reversal_of_id' => ['prohibited'],
        ];
    }
}
