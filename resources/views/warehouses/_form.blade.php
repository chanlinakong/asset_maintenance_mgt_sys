{{-- Warehouse Information --}}
<div class="space-y-6">

    <div>
        <h2 class="text-base font-semibold text-gray-800">
            Warehouse Information
        </h2>

        <p class="mt-1 text-sm text-gray-500">
            Enter the basic information and identification details of this warehouse.
        </p>
    </div>

    <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">

        {{-- Warehouse Code --}}
        <div>
            <label for="warehouse_code" class="mb-2 block text-sm font-medium text-gray-700">
                Warehouse Code
            </label>

            <input type="text" name="warehouse_code" id="warehouse_code"
                value="{{ old('warehouse_code', $warehouse->warehouse_code ?? '') }}"
                placeholder="{{ $isEdit ? 'Leave blank to keep existing code' : 'Leave blank for automatic code' }}"
                maxlength="30"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none">

            <p class="mt-1 text-xs text-gray-500">
                {{ $isEdit
                    ? 'Leave blank to retain the existing warehouse code.'
                    : 'Enter a code manually or leave blank to generate one automatically.' }}
            </p>

            @error('warehouse_code')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Warehouse Name --}}
        <div>
            <label for="name" class="mb-2 block text-sm font-medium text-gray-700">
                Warehouse Name <span class="text-red-500">*</span>
            </label>

            <input type="text" name="name" id="name" value="{{ old('name', $warehouse->name ?? '') }}"
                placeholder="e.g. Main Warehouse" required maxlength="150"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none">

            @error('name')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

    </div>
</div>

{{-- Location and Contact Information --}}
<div class="mt-8 border-t border-gray-100 pt-6">

    <div class="mb-5">
        <h2 class="text-base font-semibold text-gray-800">
            Location and Contact Information
        </h2>

        <p class="mt-1 text-sm text-gray-500">
            Provide the warehouse location and contact details for coordination.
        </p>
    </div>

    <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">

        {{-- Address --}}
        <div class="md:col-span-2">
            <label for="address" class="mb-2 block text-sm font-medium text-gray-700">
                Address / Location
            </label>

            <textarea name="address" id="address" rows="3" placeholder="Enter warehouse address or location..."
                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none">{{ old('address', $warehouse->address ?? '') }}</textarea>

            @error('address')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Contact Person --}}
        <div>
            <label for="manager_name" class="mb-2 block text-sm font-medium text-gray-700">
                Contact Person
            </label>

            <input type="text" name="manager_name" id="manager_name"
                value="{{ old('manager_name', $warehouse->manager_name ?? '') }}" maxlength="150"
                placeholder="Enter contact person"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none">

            @error('manager_name')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Phone --}}
        <div>
            <label for="phone" class="mb-2 block text-sm font-medium text-gray-700">
                Phone Number
            </label>

            <input type="text" name="phone" id="phone" value="{{ old('phone', $warehouse->phone ?? '') }}"
                maxlength="50" placeholder="Enter phone number"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none">

            @error('phone')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

    </div>
</div>

{{-- Additional Information --}}
<div class="mt-8 border-t border-gray-100 pt-6">

    <div class="mb-5">
        <h2 class="text-base font-semibold text-gray-800">
            Additional Information
        </h2>

        <p class="mt-1 text-sm text-gray-500">
            Add any additional information or notes related to this warehouse.
        </p>
    </div>

    <div>
        <label for="notes" class="mb-2 block text-sm font-medium text-gray-700">
            Notes
        </label>

        <textarea name="notes" id="notes" rows="5" placeholder="Additional warehouse information..."
            class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none">{{ old('notes', $warehouse->notes ?? '') }}</textarea>

        @error('notes')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>

{{-- Form Actions --}}
<div class="mt-8 flex items-center justify-end gap-3 border-t border-gray-100 pt-6">

    <a href="{{ route('warehouses.index') }}"
        class="rounded-lg border border-gray-300 px-5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
        Cancel
    </a>

    <button type="submit" class="rounded-lg bg-gray-900 px-5 py-2 text-sm font-medium text-white hover:bg-gray-800">
        {{ $isEdit ? 'Update Warehouse' : 'Save Warehouse' }}
    </button>

</div>
