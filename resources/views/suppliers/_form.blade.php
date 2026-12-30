@php
    $isEdit = isset($supplier) && $supplier->exists;

    $inputClass =
        'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-gray-500 focus:outline-none';

    $labelClass = 'mb-2 block text-sm font-medium text-gray-700';
@endphp

<div class="space-y-8">

    {{-- Supplier Information --}}
    <div>

        <div class="mb-5">
            <h2 class="text-base font-semibold text-gray-800">
                Supplier Information
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Enter the supplier's basic identification details.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">

            {{-- Supplier Name --}}
            <div>
                <label for="name" class="{{ $labelClass }}">
                    Supplier Name <span class="text-red-500">*</span>
                </label>

                <input type="text" name="name" id="name" value="{{ old('name', $supplier->name ?? '') }}"
                    placeholder="e.g. ABC Trading Company" maxlength="150" required class="{{ $inputClass }}">

                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Supplier Code --}}
            <div>
                <label for="supplier_code" class="{{ $labelClass }}">
                    Supplier Code
                </label>

                <input type="text" name="supplier_code" id="supplier_code"
                    value="{{ old('supplier_code', $supplier->supplier_code ?? '') }}"
                    placeholder="{{ $isEdit ? 'Leave unchanged to keep existing code' : 'Leave empty for automatic generation' }}"
                    maxlength="30" class="{{ $inputClass }}">

                <p class="mt-1 text-xs text-gray-500">
                    {{ $isEdit
                        ? 'Leave the existing code unchanged, or enter a new unique code.'
                        : 'Optional. A supplier code will be generated automatically if left empty.' }}
                </p>

                @error('supplier_code')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Tax Identification Number --}}
            <div>
                <label for="tax_identification_number" class="{{ $labelClass }}">
                    Tax Identification Number
                </label>

                <input type="text" name="tax_identification_number" id="tax_identification_number"
                    value="{{ old('tax_identification_number', $supplier->tax_identification_number ?? '') }}"
                    placeholder="Enter tax identification number" maxlength="100" class="{{ $inputClass }}">

                @error('tax_identification_number')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>

    </div>


    {{-- Contact Information --}}
    <div class="border-t border-gray-100 pt-6">

        <div class="mb-5">
            <h2 class="text-base font-semibold text-gray-800">
                Contact Information
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Provide the supplier's primary contact details.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">

            {{-- Contact Person --}}
            <div>
                <label for="contact_person" class="{{ $labelClass }}">
                    Contact Person
                </label>

                <input type="text" name="contact_person" id="contact_person"
                    value="{{ old('contact_person', $supplier->contact_person ?? '') }}"
                    placeholder="Enter contact person's name" maxlength="150" class="{{ $inputClass }}">

                @error('contact_person')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Phone --}}
            <div>
                <label for="phone" class="{{ $labelClass }}">
                    Phone Number
                </label>

                <input type="text" name="phone" id="phone" value="{{ old('phone', $supplier->phone ?? '') }}"
                    placeholder="e.g. 012 345 678" maxlength="50" class="{{ $inputClass }}">

                @error('phone')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Email --}}
            <div>
                <label for="email" class="{{ $labelClass }}">
                    Email Address
                </label>

                <input type="email" name="email" id="email" value="{{ old('email', $supplier->email ?? '') }}"
                    placeholder="supplier@example.com" maxlength="150" class="{{ $inputClass }}">

                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>

    </div>


    {{-- Address --}}
    <div class="border-t border-gray-100 pt-6">

        <div class="mb-5">
            <h2 class="text-base font-semibold text-gray-800">
                Address
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Enter the supplier's business or registered address.
            </p>
        </div>

        <div>
            <label for="address" class="{{ $labelClass }}">
                Supplier Address
            </label>

            <textarea name="address" id="address" rows="3" placeholder="Enter supplier address..."
                class="{{ $inputClass }} resize-y">{{ old('address', $supplier->address ?? '') }}</textarea>

            @error('address')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

    </div>


    {{-- Additional Information --}}
    <div class="border-t border-gray-100 pt-6">

        <div class="mb-5">
            <h2 class="text-base font-semibold text-gray-800">
                Additional Information
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Add any relevant notes about this supplier.
            </p>
        </div>

        <div>
            <label for="notes" class="{{ $labelClass }}">
                Notes
            </label>

            <textarea name="notes" id="notes" rows="4" placeholder="Additional supplier information..."
                class="{{ $inputClass }} resize-y">{{ old('notes', $supplier->notes ?? '') }}</textarea>

            @error('notes')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

    </div>


    {{-- Form Actions --}}
    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-6 sm:flex-row sm:justify-end">

        <a href="{{ route('suppliers.index') }}"
            class="rounded-lg border border-gray-300 bg-white px-5 py-2 text-center text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 hover:text-gray-900">
            Cancel
        </a>

        <button type="submit"
            class="rounded-lg bg-gray-900 px-5 py-2 text-sm font-medium text-white transition-colors hover:bg-gray-800">
            {{ $isEdit ? 'Update Supplier' : 'Save Supplier' }}
        </button>

    </div>

</div>
