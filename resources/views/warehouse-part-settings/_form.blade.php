@php
    $isEdit = isset($setting) && $setting->exists;

    $inputClass =
        'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500';

    $labelClass = 'mb-1.5 block text-sm font-medium text-gray-700';
@endphp

<div class="space-y-8">

    {{-- Warehouse and Part --}}
    <section>
        <div class="mb-4">
            <h2 class="text-base font-semibold text-gray-800">
                Warehouse and Part
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Select the warehouse and spare part these settings apply to.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

            <div>
                <label for="warehouse_id" class="{{ $labelClass }}">
                    Warehouse <span class="text-red-500">*</span>
                </label>

                <select name="warehouse_id" id="warehouse_id" class="{{ $inputClass }}" required>
                    <option value="">Select warehouse</option>

                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected(old('warehouse_id', $setting->warehouse_id ?? '') == $warehouse->id)>
                            {{ $warehouse->warehouse_code }} - {{ $warehouse->name }}

                            @if (!$warehouse->is_active)
                                (Inactive)
                            @endif
                        </option>
                    @endforeach
                </select>

                @error('warehouse_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="part_id" class="{{ $labelClass }}">
                    Part <span class="text-red-500">*</span>
                </label>

                <select name="part_id" id="part_id" class="{{ $inputClass }}" required>
                    <option value="">Select part</option>

                    @foreach ($parts as $part)
                        <option value="{{ $part->id }}" @selected(old('part_id', $setting->part_id ?? '') == $part->id)>
                            {{ $part->part_code }} - {{ $part->name }}

                            @if (!$part->is_active)
                                (Inactive)
                            @endif
                        </option>
                    @endforeach
                </select>

                @error('part_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </section>

    <div class="border-t border-gray-200"></div>

    {{-- Stock Limits --}}
    <section>
        <div class="mb-4">
            <h2 class="text-base font-semibold text-gray-800">
                Stock Limits
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Define the desired minimum and maximum stock quantities.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

            <div>
                <label for="minimum_stock" class="{{ $labelClass }}">
                    Minimum Stock <span class="text-red-500">*</span>
                </label>

                <input type="number" name="minimum_stock" id="minimum_stock" min="0" step="0.001"
                    value="{{ old('minimum_stock', $setting->minimum_stock ?? '0.000') }}" class="{{ $inputClass }}"
                    required>

                @error('minimum_stock')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="maximum_stock" class="{{ $labelClass }}">
                    Maximum Stock
                </label>

                <input type="number" name="maximum_stock" id="maximum_stock" min="0" step="0.001"
                    value="{{ old('maximum_stock', $setting->maximum_stock ?? '') }}" class="{{ $inputClass }}"
                    placeholder="Leave blank if not specified">

                @error('maximum_stock')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </section>

    <div class="border-t border-gray-200"></div>

    {{-- Replenishment --}}
    <section>
        <div class="mb-4">
            <h2 class="text-base font-semibold text-gray-800">
                Replenishment Settings
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Configure when replenishment should be triggered and how much to replenish.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

            <div>
                <label for="reorder_level" class="{{ $labelClass }}">
                    Reorder Level <span class="text-red-500">*</span>
                </label>

                <input type="number" name="reorder_level" id="reorder_level" min="0" step="0.001"
                    value="{{ old('reorder_level', $setting->reorder_level ?? '0.000') }}" class="{{ $inputClass }}"
                    required>

                @error('reorder_level')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="reorder_quantity" class="{{ $labelClass }}">
                    Reorder Quantity <span class="text-red-500">*</span>
                </label>

                <input type="number" name="reorder_quantity" id="reorder_quantity" min="0" step="0.001"
                    value="{{ old('reorder_quantity', $setting->reorder_quantity ?? '0.000') }}"
                    class="{{ $inputClass }}" required>

                @error('reorder_quantity')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="lead_time_days" class="{{ $labelClass }}">
                    Lead Time (Days)
                </label>

                <input type="number" name="lead_time_days" id="lead_time_days" min="0" max="65535"
                    step="1" value="{{ old('lead_time_days', $setting->lead_time_days ?? '') }}"
                    class="{{ $inputClass }}" placeholder="e.g. 7">

                @error('lead_time_days')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </section>

    {{-- Actions --}}
    <div class="flex items-center justify-end gap-3 border-t border-gray-200 pt-5">

        <a href="{{ route('warehouse-part-settings.index') }}"
            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Cancel
        </a>

        <button type="submit"
            class="rounded-lg bg-gray-900 px-5 py-2 text-sm font-medium text-white hover:bg-gray-800">
            {{ $isEdit ? 'Update Settings' : 'Save Settings' }}
        </button>

    </div>

</div>
