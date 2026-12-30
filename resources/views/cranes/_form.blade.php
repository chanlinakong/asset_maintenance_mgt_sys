<div class="space-y-6">

    {{-- Crane Information --}}
    <section>
        <h2 class="mb-4 text-lg font-semibold text-gray-800">
            Crane Information
        </h2>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

            <div>
                <label for="crane_code" class="mb-1 block text-sm font-medium text-gray-700">
                    Crane Code <span class="text-red-500">*</span>
                </label>
                <input type="text" id="crane_code" name="crane_code" value="{{ old('crane_code', $crane->crane_code) }}"
                    placeholder="e.g. FCC01" required
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                @error('crane_code')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="crane_type" class="mb-1 block text-sm font-medium text-gray-700">
                    Crane Type <span class="text-red-500">*</span>
                </label>
                <select id="crane_type" name="crane_type" required
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Select crane type</option>
                    @foreach (\App\Models\Crane::CRANE_TYPES as $type)
                        <option value="{{ $type }}" @selected(old('crane_type', $crane->crane_type) === $type)>
                            {{ $type }}
                        </option>
                    @endforeach
                </select>
                @error('crane_type')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                <label for="crane_name" class="mb-1 block text-sm font-medium text-gray-700">
                    Crane Name
                </label>
                <input type="text" id="crane_name" name="crane_name"
                    value="{{ old('crane_name', $crane->crane_name) }}" placeholder="Enter crane name"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                @error('crane_name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </section>

    <div class="border-t border-gray-200"></div>

    {{-- Customer Information --}}
    <section>
        <h2 class="mb-4 text-lg font-semibold text-gray-800">
            Customer Information
        </h2>

        <div>
            <label for="customer_id" class="mb-1 block text-sm font-medium text-gray-700">
                Customer <span class="text-red-500">*</span>
            </label>

            <select id="customer_id" name="customer_id" required
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">Select customer</option>

                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected((string) old('customer_id', $crane->customer_id) === (string) $customer->id)>
                        {{ $customer->customer_code }} - {{ $customer->name }}
                        {{ !$customer->is_active ? '(Inactive)' : '' }}
                    </option>
                @endforeach
            </select>

            @error('customer_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <p class="mt-1 text-xs text-gray-500">
                Select the customer who owns or uses this crane.
            </p>
        </div>
    </section>

    <div class="border-t border-gray-200"></div>

    {{-- Technical Information --}}
    <section>
        <h2 class="mb-4 text-lg font-semibold text-gray-800">
            Technical Information
        </h2>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

            <div>
                <label for="manufacturer" class="mb-1 block text-sm font-medium text-gray-700">
                    Manufacturer
                </label>
                <input type="text" id="manufacturer" name="manufacturer"
                    value="{{ old('manufacturer', $crane->manufacturer) }}" placeholder="Enter manufacturer"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                @error('manufacturer')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="model" class="mb-1 block text-sm font-medium text-gray-700">
                    Model
                </label>
                <input type="text" id="model" name="model" value="{{ old('model', $crane->model) }}"
                    placeholder="Enter model"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                @error('model')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="serial_number" class="mb-1 block text-sm font-medium text-gray-700">
                    Serial Number
                </label>
                <input type="text" id="serial_number" name="serial_number"
                    value="{{ old('serial_number', $crane->serial_number) }}" placeholder="Enter serial number"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                @error('serial_number')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="installation_date" class="mb-1 block text-sm font-medium text-gray-700">
                    Installation Date
                </label>
                <input type="date" id="installation_date" name="installation_date"
                    value="{{ old('installation_date', $crane->installation_date?->format('Y-m-d')) }}"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                @error('installation_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </section>

    <div class="border-t border-gray-200"></div>

    {{-- Operational Information --}}
    <section>
        <h2 class="mb-4 text-lg font-semibold text-gray-800">
            Operational Information
        </h2>

        @if ($crane->exists)
            @if ($crane->status === \App\Models\Crane::STATUS_MAINTENANCE)
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    This crane is currently under maintenance. Its status is managed by maintenance records.
                </div>
            @else
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-gray-700">
                        Status <span class="text-red-500">*</span>
                    </label>

                    <select id="status" name="status" required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="active" @selected(old('status', $crane->status) === 'active')>
                            Active
                        </option>
                        <option value="out_of_service" @selected(old('status', $crane->status) === 'out_of_service')>
                            Out of Service
                        </option>
                    </select>

                    @error('status')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            @endif
        @else
            <p class="text-sm text-gray-600">
                New cranes will automatically be assigned the Active status.
            </p>
        @endif
    </section>

    <div class="border-t border-gray-200"></div>

    {{-- Additional Information --}}
    <section>
        <h2 class="mb-4 text-lg font-semibold text-gray-800">
            Additional Information
        </h2>

        <div>
            <label for="notes" class="mb-1 block text-sm font-medium text-gray-700">
                Notes
            </label>
            <textarea id="notes" name="notes" rows="4" placeholder="Enter additional information..."
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">{{ old('notes', $crane->notes) }}</textarea>

            @error('notes')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </section>

    {{-- Crane Attachments --}}
    <div class="flex flex-col">
        <label class="mb-2 block text-sm font-medium text-gray-700">
            Crane Attachments
        </label>

        @if ($crane->exists)
            <div
                class="flex min-h-[160px] flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 bg-gray-50 p-5 text-center">

                <div class="mb-3 rounded-full bg-blue-100 p-3">
                    <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M12 16V4m0 0L7 9m5-5l5 5M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3" />
                    </svg>
                </div>

                <p class="text-sm font-medium text-gray-700">
                    Upload crane documents, certificates, and pictures
                </p>

                <p class="mt-1 text-xs text-gray-500">
                    PDF, DOC, DOCX, JPG, JPEG, PNG, WEBP
                </p>

                <button type="button" @click="$dispatch('open-crane-uploads')"
                    class="mt-3 inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>

                    Upload files
                </button>

            </div>

            <p class="mt-2 text-xs text-gray-500">
                Images: maximum 5 MB. PDF and Word documents: maximum 10 MB per file.
            </p>

            @error('attachments')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        @else
            <div
                class="flex min-h-[160px] flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 bg-gray-50 p-5 text-center">

                <svg class="mb-2 h-7 w-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>

                <p class="text-sm font-medium text-gray-700">
                    Save the crane first
                </p>

                <p class="mt-1 text-xs text-gray-500">
                    You can upload documents and pictures after creating the crane.
                </p>

            </div>
        @endif
    </div>
</div>
