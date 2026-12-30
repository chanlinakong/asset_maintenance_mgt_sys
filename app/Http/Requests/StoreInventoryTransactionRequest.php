<?php

namespace App\Http\Requests;

use App\Models\InventoryTransaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            'create',
            InventoryTransaction::class
        ) ?? false;
    }

    public function rules(): array
    {
        $type = $this->input('transaction_type');

        $isTransfer = $type === InventoryTransaction::TYPE_TRANSFER;
        $isReturn = $type === InventoryTransaction::TYPE_RETURN;
        $isAdjustment = $type === InventoryTransaction::TYPE_ADJUSTMENT;
        $isReceipt = $type === InventoryTransaction::TYPE_RECEIPT;

        return [
            'transaction_type' => [
                'required',
                Rule::in([
                    InventoryTransaction::TYPE_RECEIPT,
                    InventoryTransaction::TYPE_ISSUE,
                    InventoryTransaction::TYPE_RETURN,
                    InventoryTransaction::TYPE_ADJUSTMENT,
                    InventoryTransaction::TYPE_TRANSFER,
                ]),
            ],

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

            'transaction_date' => [
                'required',
                'date',
            ],

            'reference_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'notes' => [
                'nullable',
                'string',
            ],

            // Transaction items
            'items' => [
                'required',
                'array',
                'min:1',
            ],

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
                function ($attribute, $value, $fail) use ($type) {
                    preg_match('/items\.(\d+)\.unit_cost/', $attribute, $matches);

                    $index = $matches[1] ?? null;
                    $direction = $index !== null
                        ? $this->input("items.{$index}.adjustment_direction")
                        : null;

                    $required = $type === InventoryTransaction::TYPE_RECEIPT
                        || (
                            $type === InventoryTransaction::TYPE_ADJUSTMENT
                            && $direction === 'increase'
                        );

                    if ($required && ($value === null || $value === '')) {
                        $fail('A unit cost is required for this item.');
                    }

                    if (
                        !$required
                        && $value !== null
                        && $value !== ''
                    ) {
                        $fail('Unit cost must not be supplied for this transaction item.');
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

            'items.*.adjustment_direction' => [
                Rule::requiredIf($isAdjustment),
                Rule::when(
                    $isAdjustment,
                    ['in:increase,decrease'],
                    ['prohibited']
                ),
            ],

            'items.*.adjustment_reason' => Rule::when(
                $isAdjustment,
                ['required', 'string', 'max:100'],
                ['prohibited']
            ),
            'items.*.notes' => [
                'nullable',
                'string',
            ],

            // Never accept system-managed fields from the browser.
            'transaction_number' => ['prohibited'],
            'status' => ['prohibited'],
            'created_by' => ['prohibited'],
            'posted_by' => ['prohibited'],
            'posted_at' => ['prohibited'],
            'reversal_of_id' => ['prohibited'],
        ];
    }
}
