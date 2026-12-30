@php
    $isEdit = isset($part) && $part->exists;

    $inputClass =
        'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500';

    $labelClass = 'mb-2 block text-sm font-medium text-gray-700';

    $isStockTracked = (bool) old('is_stock_tracked', $part->is_stock_tracked ?? true);
@endphp

<div class="space-y-8" x-data="partMasterData({
    categories: @js($categories->values()),
    units: @js($units->values()),
    partTypes: @js($partTypes->values()),

    selected: {
        category: @js((string) old('category_id', $part->category_id ?? '')),
        unit: @js((string) old('unit_id', $part->unit_id ?? '')),
        partType: @js((string) old('part_type_id', $part->part_type_id ?? '')),
    },

    urls: {
        category: @js(route('part-categories.store')),
        unit: @js(route('part-units.store')),
        partType: @js(route('part-types.store')),
    },

    csrf: @js(csrf_token()),
})">

    {{-- Part Information --}}

    <div>
        <div class="mb-5">
            <h2 class="text-base font-semibold text-gray-800">
                Part Information
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Enter the basic information about this spare part.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">

            {{-- Part Name --}}
            <div>
                <label for="name" class="{{ $labelClass }}">
                    Part Name <span class="text-red-500">*</span>
                </label>

                <input type="text" name="name" id="name" value="{{ old('name', $part->name ?? '') }}"
                    placeholder="e.g. Engine Oil Filter" required maxlength="150" class="{{ $inputClass }}">

                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Part Code --}}
            <div>
                <label for="part_code" class="{{ $labelClass }}">
                    Part Code <span class="text-red-500">*</span>
                </label>

                <input type="text" name="part_code" id="part_code"
                    value="{{ old('part_code', $part->part_code ?? '') }}" placeholder="e.g. FLT-001" required
                    maxlength="50" class="{{ $inputClass }}">

                @error('part_code')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Barcode --}}
            <div>
                <label for="barcode" class="{{ $labelClass }}">
                    Barcode
                </label>

                <input type="text" name="barcode" id="barcode" value="{{ old('barcode', $part->barcode ?? '') }}"
                    placeholder="Scan or enter barcode" maxlength="100" class="{{ $inputClass }}">

                <p class="mt-1 text-xs text-gray-500">
                    Optional. Can be a manufacturer barcode or an internally assigned barcode.
                </p>

                @error('barcode')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Category --}}
            <div>
                <label for="category_id" class="{{ $labelClass }}">
                    Category
                </label>

                <select name="category_id" id="category_id" x-model="selected.category"
                    @change="handleSelect('category', $event)" class="{{ $inputClass }}">
                    <option value="">Select Category</option>

                    <template x-for="category in categories" :key="category.id">
                        <option :value="String(category.id)" x-text="category.name"></option>
                    </template>

                    <option value="__add_new__">
                        + Add New Category
                    </option>
                </select>

                @error('category_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Unit --}}
            <div>
                <label for="unit_id" class="{{ $labelClass }}">
                    Unit <span class="text-red-500">*</span>
                </label>

                <select name="unit_id" id="unit_id" required x-model="selected.unit"
                    @change="handleSelect('unit', $event)" class="{{ $inputClass }}">
                    <option value="">Select Unit</option>

                    <template x-for="unit in units" :key="unit.id">
                        <option :value="String(unit.id)"
                            x-text="unit.abbreviation
                ? `${unit.name} (${unit.abbreviation})`
                : unit.name">
                        </option>
                    </template>

                    <option value="__add_new__">
                        + Add New Unit
                    </option>
                </select>

                @error('unit_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Part Type --}}
            <div>
                <label for="part_type_id" class="{{ $labelClass }}">
                    Part Type <span class="text-red-500">*</span>
                </label>

                <select name="part_type_id" id="part_type_id" required x-model="selected.partType"
                    @change="handleSelect('partType', $event)" class="{{ $inputClass }}">
                    <option value="">Select Part Type</option>

                    <template x-for="type in partTypes" :key="type.id">
                        <option :value="String(type.id)" x-text="type.name"></option>
                    </template>

                    <option value="__add_new__">
                        + Add New Part Type
                    </option>
                </select>

                @error('part_type_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>


    {{-- Stock and Pricing --}}

    <div class="border-t border-gray-100 pt-6">

        <div class="mb-5">
            <h2 class="text-base font-semibold text-gray-800">
                Stock and Pricing
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Set the default unit cost and available stock quantity.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">

            {{-- Default Unit Cost --}}
            <div>
                <label for="default_unit_cost" class="{{ $labelClass }}">
                    Default Unit Cost <span class="text-red-500">*</span>
                </label>

                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-gray-500">
                        $
                    </span>

                    <input type="number" name="default_unit_cost" id="default_unit_cost"
                        value="{{ old('default_unit_cost', $part->default_unit_cost ?? '0.00') }}" min="0"
                        step="0.01" required placeholder="0.00" class="{{ $inputClass }} pl-8">
                </div>

                <p class="mt-1 text-xs text-gray-500">
                    Default cost per unit.
                </p>

                @error('default_unit_cost')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Default Selling Price --}}
            <div>
                <label for="default_sale_price" class="{{ $labelClass }}">
                    Default Selling Price
                </label>

                <input type="number" name="default_sale_price" id="default_sale_price" min="0"
                    step="0.01" value="{{ old('default_sale_price', $part->default_sale_price ?? '0.00') }}"
                    class="{{ $inputClass }}">

                <p class="mt-1 text-xs text-gray-500">
                    Customer selling price per unit. This is separate from purchase cost.
                </p>

                @error('default_sale_price')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Stock Tracking --}}
            <div class="md:col-span-2">
                <div class="rounded-lg border border-gray-200 p-4">

                    <div class="flex items-start gap-3">

                        <input type="hidden" name="is_stock_tracked" value="0">

                        <input type="checkbox" name="is_stock_tracked" id="is_stock_tracked" value="1"
                            @checked($isStockTracked)
                            class="mt-1 h-4 w-4 rounded border-gray-300 text-gray-900 focus:ring-gray-500">

                        <div>
                            <label for="is_stock_tracked" class="text-sm font-medium text-gray-800">
                                Track inventory stock
                            </label>

                            <p class="mt-1 text-sm text-gray-500">
                                Enable this when the part's quantity should be tracked through inventory transactions.
                            </p>
                        </div>

                    </div>

                    @error('is_stock_tracked')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                </div>
            </div>

        </div>
    </div>


    {{-- Additional Information --}}

    <div class="border-t border-gray-100 pt-6">

        <div class="mb-5">
            <h2 class="text-base font-semibold text-gray-800">
                Additional Information
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Add notes or other relevant information about this spare part.
            </p>
        </div>

        <div>
            <label for="notes" class="{{ $labelClass }}">
                Notes
            </label>

            <textarea name="notes" id="notes" rows="5" placeholder="Additional part information..."
                class="{{ $inputClass }} resize-y">{{ old('notes', $part->notes ?? '') }}</textarea>

            @error('notes')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

    </div>

    {{-- Spare Part Attachments --}}
    <div class="mt-8 border-t border-gray-100 pt-6">

        <div class="mb-5">
            <h2 class="text-base font-semibold text-gray-800">
                Attachments
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Add pictures, specifications, manuals and other documents related to this spare part.
            </p>
        </div>

        @include('parts.partials.attachments')

    </div>


    {{-- Form Actions --}}

    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-6 sm:flex-row sm:justify-end">

        <a href="{{ $cancelUrl ?? route('parts.index') }}"
            class="rounded-lg border border-gray-300 bg-white px-5 py-2 text-center text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 hover:text-gray-900">
            Cancel
        </a>

        <button type="submit"
            class="rounded-lg bg-gray-900 px-5 py-2 text-sm font-medium text-white transition-colors hover:bg-gray-800">
            {{ $isEdit ? 'Update Part' : 'Save Part' }}
        </button>

    </div>


    {{-- Master Data Modal --}}

    <template x-if="activeMaster !== null">
        <div x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4 py-6"
            @keydown.escape.window="closeModal()" @click.self="closeModal()">

            <div x-show="activeMaster !== null" x-transition @click.stop
                class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">

                {{-- Modal Header --}}
                <div class="mb-5 flex items-start justify-between">

                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">

                            <span x-show="activeMaster === 'category'">
                                Add New Category
                            </span>

                            <span x-show="activeMaster === 'unit'">
                                Add New Unit
                            </span>

                            <span x-show="activeMaster === 'partType'">
                                Add New Part Type
                            </span>

                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            Add a new option to the Parts catalog.
                        </p>
                    </div>

                    <button type="button" @click="closeModal()" :disabled="saving"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700 disabled:opacity-50"
                        aria-label="Close modal">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>

                </div>


                {{-- General Error --}}
                <div x-show="generalError" x-text="generalError" x-cloak role="alert"
                    class="mb-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700"></div>


                <div class="space-y-4">

                    {{-- Name --}}
                    <div>
                        <label for="master_name" class="{{ $labelClass }}">
                            Name <span class="text-red-500">*</span>
                        </label>

                        <input type="text" id="master_name" x-model="form.name" maxlength="100"
                            placeholder="Enter name" class="{{ $inputClass }}"
                            :class="{ 'border-red-500': errors.name }" @keydown.enter.prevent="saveMaster()">

                        <template x-if="errors.name">
                            <p class="mt-1 text-sm text-red-600" x-text="errors.name[0]"></p>
                        </template>
                    </div>


                    {{-- Unit Abbreviation --}}
                    <div x-show="activeMaster === 'unit'">

                        <label for="master_abbreviation" class="{{ $labelClass }}">
                            Abbreviation
                        </label>

                        <input type="text" id="master_abbreviation" x-model="form.abbreviation" maxlength="20"
                            placeholder="e.g. pcs, kg, L" class="{{ $inputClass }}"
                            :class="{ 'border-red-500': errors.abbreviation }">

                        <template x-if="errors.abbreviation">
                            <p class="mt-1 text-sm text-red-600" x-text="errors.abbreviation[0]"></p>
                        </template>

                    </div>


                    {{-- Description --}}
                    <div x-show="activeMaster !== 'unit'">

                        <label for="master_description" class="{{ $labelClass }}">
                            Description
                        </label>

                        <textarea id="master_description" x-model="form.description" rows="3" maxlength="2000"
                            placeholder="Optional description..." class="{{ $inputClass }} resize-y"
                            :class="{ 'border-red-500': errors.description }"></textarea>

                        <template x-if="errors.description">
                            <p class="mt-1 text-sm text-red-600" x-text="errors.description[0]"></p>
                        </template>

                    </div>


                    {{-- Actions --}}
                    <div class="flex justify-end gap-3 border-t border-gray-100 pt-5">

                        <button type="button" @click="closeModal()" :disabled="saving"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50">
                            Cancel
                        </button>

                        <button type="button" @click="saveMaster()" :disabled="saving || !form.name.trim()"
                            class="inline-flex items-center gap-2 rounded-lg bg-gray-900 px-5 py-2 text-sm font-medium text-white hover:bg-gray-800 disabled:cursor-not-allowed disabled:opacity-60">

                            <svg x-show="saving" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10"
                                    stroke="currentColor" stroke-width="4">
                                </circle>

                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z">
                                </path>
                            </svg>

                            <span x-text="saving ? 'Saving...' : 'Save'"></span>

                        </button>

                    </div>

                </div>

            </div>

        </div>
    </template>

</div>


<script>
    window.partMasterData = function(config) {
        return {
            // Master Data

            categories: config.categories ?? [],
            units: config.units ?? [],
            partTypes: config.partTypes ?? [],

            selected: {
                category: config.selected?.category ?? '',
                unit: config.selected?.unit ?? '',
                partType: config.selected?.partType ?? '',
            },

            urls: config.urls,
            csrf: config.csrf,

            // Modal State

            activeMaster: null,

            // Previous dropdown selection
            previousSelection: '',

            // Form State

            form: {
                name: '',
                abbreviation: '',
                description: '',
            },

            errors: {},
            generalError: '',
            saving: false,


            // Handle Dropdown Selection

            handleSelect(field, event) {
                const value = event.target.value;

                // User selected Add New
                if (value === '__add_new__') {

                    // Preserve the previous selection
                    this.previousSelection = this.selected[field];

                    // Restore the dropdown to its previous value
                    event.target.value = this.previousSelection;

                    // Open the corresponding modal
                    this.openModal(field);

                    return;
                }

                // Normal selection
                this.selected[field] = value;
            },


            // Open Modal

            openModal(type) {
                this.activeMaster = type;

                this.form = {
                    name: '',
                    abbreviation: '',
                    description: '',
                };

                this.errors = {};
                this.generalError = '';

                // Focus the name input after rendering
                this.$nextTick(() => {
                    document.getElementById('master_name')?.focus();
                });
            },


            // Close Modal

            closeModal() {
                if (this.saving) {
                    return;
                }

                this.activeMaster = null;

                this.form = {
                    name: '',
                    abbreviation: '',
                    description: '',
                };

                this.errors = {};
                this.generalError = '';
            },


            // Save Master Data

            async saveMaster() {
                if (this.saving || !this.activeMaster) {
                    return;
                }

                const type = this.activeMaster;

                const name = this.form.name.trim();

                if (!name) {
                    this.errors = {
                        name: ['The name field is required.'],
                    };

                    return;
                }

                this.saving = true;
                this.errors = {};
                this.generalError = '';

                const payload = {
                    name: name,
                };

                // Unit-specific field
                if (type === 'unit') {
                    payload.abbreviation =
                        this.form.abbreviation.trim() || null;
                }

                // Category / Part Type-specific field
                else {
                    payload.description =
                        this.form.description.trim() || null;
                }

                try {
                    const response = await fetch(this.urls[type], {
                        method: 'POST',

                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },

                        body: JSON.stringify(payload),
                    });

                    // Handle JSON response
                    let result;

                    try {
                        result = await response.json();
                    } catch {
                        throw new Error(
                            'The server returned an invalid response.'
                        );
                    }

                    // Validation errors
                    if (response.status === 422) {
                        this.errors = result.errors ?? {};

                        this.generalError =
                            result.message && !result.errors ?
                            result.message :
                            '';

                        return;
                    }

                    // Other server errors
                    if (!response.ok) {
                        this.generalError =
                            result.message ?? 'Unable to save this option.';

                        return;
                    }

                    // Verify returned data
                    const item = result.data;

                    if (!item || !item.id || !item.name) {
                        throw new Error(
                            'The server response is missing the new record data.'
                        );
                    }

                    // Add new master data to the corresponding dropdown
                    if (type === 'category') {
                        this.categories.push(item);
                        this.selected.category = String(item.id);
                    } else if (type === 'unit') {
                        this.units.push(item);
                        this.selected.unit = String(item.id);
                    } else if (type === 'partType') {
                        this.partTypes.push(item);
                        this.selected.partType = String(item.id);
                    }

                    // Close modal after successful save
                    this.closeModal();

                } catch (error) {
                    console.error('Master data error:', error);

                    this.generalError =
                        error.message ??
                        'A network error occurred. Please try again.';

                } finally {
                    this.saving = false;
                }
            },
        };
    };
</script>
