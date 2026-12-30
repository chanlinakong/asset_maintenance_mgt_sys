@php
    $transaction = $transaction ?? null;
    $isEditing = $transaction !== null;

    $initialType = old('transaction_type', $transaction?->transaction_type ?? 'receipt');

    $initialItems = old('items');

    if ($initialItems === null) {
        $initialItems = $transaction
            ? $transaction->items
                ->map(
                    fn($item) => [
                        'part_id' => $item->part_id,
                        'quantity' => $item->quantity,
                        'unit_cost' => $item->unit_cost,
                        'related_transaction_item_id' => $item->related_transaction_item_id,
                        'adjustment_direction' => $item->adjustment_direction,
                        'adjustment_reason' => $item->adjustment_reason,
                        'notes' => $item->notes,
                    ],
                )
                ->values()
                ->all()
            : [
                [
                    'part_id' => '',
                    'quantity' => '1.000',
                    'unit_cost' => '',
                    'related_transaction_item_id' => '',
                    'adjustment_direction' => 'increase',
                    'adjustment_reason' => '',
                    'notes' => '',
                ],
            ];
    }

    $partOptions = $parts
        ->map(
            fn($part) => [
                'id' => $part->id,
                'name' => $part->name,
                'code' => $part->part_code,
                'unit' => $part->partUnit?->name ?? '',
            ],
        )
        ->values();

    $returnOptions = $returnableIssueItems
        ->map(
            fn($item) => [
                'id' => $item->id,
                'part_id' => $item->part_id,
                'label' =>
                    ($item->transaction?->transaction_number ?? 'Issue') .
                    ' — ' .
                    ($item->part?->name ?? 'Part') .
                    ' (Issued: ' .
                    $item->quantity .
                    ')',
            ],
        )
        ->values();
@endphp

<div x-data="inventoryTransactionForm(
    @js($initialType),
    @js($initialItems),
    @js($partOptions),
    @js($returnOptions)
)" class="space-y-6">

    {{-- General information --}}
    <section class="space-y-4">
        <h2 class="text-base font-semibold text-gray-900">
            Transaction Information
        </h2>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

            <div>
                <label for="transaction_type" class="mb-1.5 block text-sm font-medium text-gray-700">
                    Transaction Type <span class="text-red-500">*</span>
                </label>

                <select id="transaction_type" name="transaction_type" x-model="type" @disabled($isEditing) required
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none disabled:bg-gray-100">
                    <option value="receipt">Stock Receipt</option>
                    <option value="issue">Stock Issue</option>
                    <option value="return">Stock Return</option>
                    <option value="transfer">Stock Transfer</option>
                    <option value="adjustment">Stock Adjustment</option>
                </select>

                @error('transaction_type')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror

                @if ($isEditing)
                    <p class="mt-1 text-xs text-gray-500">
                        Transaction type cannot be changed after creation.
                    </p>
                @endif
            </div>

            <div>
                <label for="transaction_date" class="mb-1.5 block text-sm font-medium text-gray-700">
                    Transaction Date <span class="text-red-500">*</span>
                </label>

                <input id="transaction_date" type="datetime-local" name="transaction_date"
                    value="{{ old('transaction_date', $transaction?->transaction_date?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}"
                    required
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">

                @error('transaction_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="warehouse_id" class="mb-1.5 block text-sm font-medium text-gray-700">
                    <span x-text="type === 'transfer' ? 'Source Warehouse' : 'Warehouse'"></span>
                    <span class="text-red-500">*</span>
                </label>

                <select id="warehouse_id" name="warehouse_id" required
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">
                    <option value="">Select warehouse</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id', $transaction?->warehouse_id) === (string) $warehouse->id)>
                            {{ $warehouse->name }} ({{ $warehouse->warehouse_code }})
                        </option>
                    @endforeach
                </select>

                @error('warehouse_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div x-show="type === 'transfer'" x-cloak>
                <label for="related_warehouse_id" class="mb-1.5 block text-sm font-medium text-gray-700">
                    Destination Warehouse <span class="text-red-500">*</span>
                </label>

                <select id="related_warehouse_id" name="related_warehouse_id" :required="type === 'transfer'"
                    :disabled="type !== 'transfer'"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">
                    <option value="">Select destination</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected((string) old('related_warehouse_id', $transaction?->related_warehouse_id) === (string) $warehouse->id)>
                            {{ $warehouse->name }} ({{ $warehouse->warehouse_code }})
                        </option>
                    @endforeach
                </select>

                @error('related_warehouse_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="reference_number" class="mb-1.5 block text-sm font-medium text-gray-700">
                    Reference Number
                </label>

                <input id="reference_number" type="text" name="reference_number" maxlength="100"
                    value="{{ old('reference_number', $transaction?->reference_number) }}"
                    placeholder="e.g. supplier invoice or internal reference"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">

                @error('reference_number')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>

        <div>
            <label for="notes" class="mb-1.5 block text-sm font-medium text-gray-700">
                Notes
            </label>

            <textarea id="notes" name="notes" rows="3"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none"
                placeholder="Additional transaction information...">{{ old('notes', $transaction?->notes) }}</textarea>

            @error('notes')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </section>

    <div class="border-t border-gray-200"></div>

    {{-- Transaction items --}}
    <section class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-gray-900">
                    Transaction Items
                </h2>

                <p class="mt-1 text-sm text-gray-500" x-text="description()"></p>
            </div>

            <button type="button" @click="addItem()"
                class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                + Add Item
            </button>
        </div>

        <div class="space-y-4">
            <template x-for="(item, index) in items" :key="item.key">
                <div class="rounded-xl border border-gray-200 p-4 sm:p-5">

                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-gray-800">
                            Item <span x-text="index + 1"></span>
                        </h3>

                        <button type="button" @click="removeItem(index)" :disabled="items.length === 1"
                            class="text-sm font-medium text-red-600 hover:text-red-700 disabled:cursor-not-allowed disabled:text-gray-300">
                            Remove
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

                        {{-- Part selection --}}
                        <div class="sm:col-span-2 lg:col-span-1">
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Part <span class="text-red-500">*</span>
                            </label>

                            <select :name="`items[${index}][part_id]`" x-model="item.part_id"
                                @change="partChanged(item)" required
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">
                                <option value="">Select part</option>
                                <template x-for="part in parts" :key="part.id">
                                    <option :value="part.id" x-text="`${part.code} — ${part.name}`">
                                    </option>
                                </template>
                            </select>

                            <template x-if="partUnit(item.part_id)">
                                <p class="mt-1 text-xs text-gray-500" x-text="`Unit: ${partUnit(item.part_id)}`"></p>
                            </template>
                        </div>

                        {{-- Return original issue --}}
                        <div x-show="type === 'return'" x-cloak>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Original Issue Item <span class="text-red-500">*</span>
                            </label>

                            <select :name="`items[${index}][related_transaction_item_id]`"
                                x-model="item.related_transaction_item_id" :required="type === 'return'"
                                :disabled="type !== 'return'" @change="selectOriginalIssue(item)"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">
                                <option value="">Select original issue</option>

                                <template x-for="original in returnItems" :key="original.id">
                                    <option :value="original.id" x-text="original.label">
                                    </option>
                                </template>
                            </select>
                        </div>

                        {{-- Quantity --}}
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Quantity <span class="text-red-500">*</span>
                            </label>

                            <input type="number" step="0.001" min="0.001" :name="`items[${index}][quantity]`"
                                x-model="item.quantity" required
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">
                        </div>

                        {{-- Unit cost --}}
                        <div x-show="requiresUnitCost(item)" x-cloak>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Unit Cost <span class="text-red-500">*</span>
                            </label>

                            <input type="number" step="0.01" min="0" :name="`items[${index}][unit_cost]`"
                                x-model="item.unit_cost" :required="requiresUnitCost(item)"
                                :disabled="!requiresUnitCost(item)"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">
                        </div>

                        {{-- Adjustment direction --}}
                        <div x-show="type === 'adjustment'" x-cloak>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Adjustment Direction <span class="text-red-500">*</span>
                            </label>

                            <select :name="`items[${index}][adjustment_direction]`"
                                x-model="item.adjustment_direction" :required="type === 'adjustment'"
                                :disabled="type !== 'adjustment'"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">
                                <option value="increase">Increase stock</option>
                                <option value="decrease">Decrease stock</option>
                            </select>
                        </div>

                        {{-- Adjustment reason --}}
                        <div x-show="type === 'adjustment'" x-cloak>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Adjustment Reason <span class="text-red-500">*</span>
                            </label>

                            <input type="text" maxlength="100" :name="`items[${index}][adjustment_reason]`"
                                x-model="item.adjustment_reason" :required="type === 'adjustment'"
                                :disabled="type !== 'adjustment'" placeholder="Explain the stock correction"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">
                        </div>

                        {{-- Item notes --}}
                        <div class="sm:col-span-2 lg:col-span-3">
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Item Notes
                            </label>

                            <input type="text" :name="`items[${index}][notes]`" x-model="item.notes"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">
                        </div>

                    </div>

                    <template
                        x-if="type === 'issue' || type === 'transfer' || (type === 'adjustment' && item.adjustment_direction === 'decrease')">
                        <p class="mt-3 rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-700">
                            The system will calculate the cost using the warehouse's FIFO stock layers when this
                            transaction is posted.
                        </p>
                    </template>

                    <template x-if="type === 'return'">
                        <p class="mt-3 rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-700">
                            Returned stock will use the original issue's FIFO allocation cost.
                        </p>
                    </template>
                </div>
            </template>
        </div>

        @error('items')
            <p class="text-sm text-red-600">{{ $message }}</p>
        @enderror

        @foreach ($errors->get('items.*') as $messages)
            @foreach ($messages as $message)
                <p class="text-sm text-red-600">{{ $message }}</p>
            @endforeach
        @endforeach
    </section>

    <div class="flex flex-col-reverse gap-3 border-t border-gray-200 pt-5 sm:flex-row sm:justify-end">
        <a href="{{ $isEditing ? route('inventory.transactions.show', $transaction) : route('inventory.transactions.index') }}"
            class="rounded-lg border border-gray-300 px-5 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
            Cancel
        </a>

        <button type="submit"
            class="rounded-lg bg-gray-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-gray-800">
            {{ $isEditing ? 'Save Changes' : 'Save as Draft' }}
        </button>
    </div>
</div>

<script>
    function inventoryTransactionForm(initialType, initialItems, parts, returnItems) {
        return {
            type: initialType,
            parts: parts,
            returnItems: returnItems,

            items: (initialItems.length ? initialItems : [{}]).map((item, index) => ({
                key: `${Date.now()}-${index}`,
                part_id: item.part_id ?? '',
                quantity: item.quantity ?? '1.000',
                unit_cost: item.unit_cost ?? '',
                related_transaction_item_id: item.related_transaction_item_id ?? '',
                adjustment_direction: item.adjustment_direction ?? 'increase',
                adjustment_reason: item.adjustment_reason ?? '',
                notes: item.notes ?? '',
            })),

            addItem() {
                this.items.push({
                    key: `${Date.now()}-${Math.random()}`,
                    part_id: '',
                    quantity: '1.000',
                    unit_cost: '',
                    related_transaction_item_id: '',
                    adjustment_direction: 'increase',
                    adjustment_reason: '',
                    notes: '',
                });
            },

            removeItem(index) {
                if (this.items.length > 1) {
                    this.items.splice(index, 1);
                }
            },

            description() {
                const descriptions = {
                    receipt: 'Record stock received into the selected warehouse.',
                    issue: 'Issue existing stock from the selected warehouse using FIFO costing.',
                    return: 'Return previously issued stock at its original FIFO cost.',
                    transfer: 'Move stock between warehouses while preserving FIFO costs.',
                    adjustment: 'Correct stock quantity with an increase or decrease reason.',
                };

                return descriptions[this.type] ?? '';
            },

            partUnit(partId) {
                const part = this.parts.find(part => String(part.id) === String(partId));
                return part?.unit ?? '';
            },

            partChanged(item) {
                if (this.type === 'return') {
                    item.related_transaction_item_id = '';
                }
            },

            selectOriginalIssue(item) {
                const original = this.returnItems.find(
                    entry => String(entry.id) === String(item.related_transaction_item_id)
                );

                if (original) {
                    item.part_id = String(original.part_id);
                }
            },

            requiresUnitCost(item) {
                return this.type === 'receipt' ||
                    (this.type === 'adjustment' && item.adjustment_direction === 'increase');
            },
        };
    }
</script>
