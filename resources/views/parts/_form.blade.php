@php
    $isEdit = isset($part) && $part->exists;

    $inputClass = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-gray-500 focus:outline-none';

    $labelClass = 'mb-2 block text-sm font-medium text-gray-700';
@endphp

<div class="space-y-8">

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

                <input
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name', $part->name ?? '') }}"
                    placeholder="e.g. Engine Oil Filter"
                    required
                    maxlength="255"
                    class="{{ $inputClass }}"
                >

                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Part Code --}}
            <div>
                <label for="part_code" class="{{ $labelClass }}">
                    Part Code
                </label>

                <input
                    type="text"
                    name="part_code"
                    id="part_code"
                    value="{{ old('part_code', $part->part_code ?? '') }}"
                    placeholder="e.g. FLT-001"
                    maxlength="100"
                    class="{{ $inputClass }}"
                >

                @error('part_code')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Category --}}
            <div>
                <label for="category" class="{{ $labelClass }}">
                    Category
                </label>

                <input
                    type="text"
                    name="category"
                    id="category"
                    value="{{ old('category', $part->category ?? '') }}"
                    placeholder="e.g. Engine, Electrical, Hydraulic"
                    maxlength="100"
                    class="{{ $inputClass }}"
                >

                @error('category')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Unit --}}
            <div>
                <label for="unit" class="{{ $labelClass }}">
                    Unit <span class="text-red-500">*</span>
                </label>

                <input
                    type="text"
                    name="unit"
                    id="unit"
                    value="{{ old('unit', $part->unit ?? '') }}"
                    placeholder="e.g. Piece, Litre, Set"
                    required
                    maxlength="50"
                    class="{{ $inputClass }}"
                >

                @error('unit')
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

                    <input
                        type="number"
                        name="default_unit_cost"
                        id="default_unit_cost"
                        value="{{ old('default_unit_cost', $part->default_unit_cost ?? '0.00') }}"
                        min="0"
                        step="0.01"
                        required
                        placeholder="0.00"
                        class="{{ $inputClass }} pl-8"
                    >

                </div>

                <p class="mt-1 text-xs text-gray-500">
                    Default cost per unit.
                </p>

                @error('default_unit_cost')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Stock Quantity --}}
            <div>
                <label for="stock_quantity" class="{{ $labelClass }}">
                    Stock Quantity <span class="text-red-500">*</span>
                </label>

                <input
                    type="number"
                    name="stock_quantity"
                    id="stock_quantity"
                    value="{{ old('stock_quantity', $part->stock_quantity ?? 0) }}"
                    min="0"
                    step="0.001"
                    required
                    placeholder="Enter available quantity"
                    class="{{ $inputClass }}"
                >

                <p class="mt-1 text-xs text-gray-500">
                    Current available stock.
                </p>

                @error('stock_quantity')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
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

            <textarea
                name="notes"
                id="notes"
                rows="5"
                placeholder="Additional part information..."
                class="{{ $inputClass }} resize-y"
            >{{ old('notes', $part->notes ?? '') }}</textarea>

            @error('notes')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror

        </div>

    </div>


    {{-- Form Actions --}}
    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-6 sm:flex-row sm:justify-end">

        <a
            href="{{ $cancelUrl ?? route('parts.index') }}"
            class="rounded-lg border border-gray-300 bg-white px-5 py-2 text-center text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 hover:text-gray-900 focus:outline-none"
        >
            Cancel
        </a>

        <button
            type="submit"
            class="rounded-lg bg-gray-900 px-5 py-2 text-sm font-medium text-white transition-colors hover:bg-gray-800 focus:outline-none"
        >
            {{ $isEdit ? 'Update Part' : 'Save Part' }}
        </button>

    </div>

</div>
