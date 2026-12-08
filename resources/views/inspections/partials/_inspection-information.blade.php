<section class="overflow-hidden rounded-xl bg-white shadow-sm">
    <div class="border-b border-gray-200 px-5 py-4 sm:px-6">
        <h2 class="font-semibold text-gray-900">Inspection Information</h2>
        <p class="mt-1 text-sm text-gray-500">Basic information about this inspection.</p>
    </div>

    <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
        <div class="sm:col-span-2">
            <label for="vehicle_id" class="mb-1.5 block text-sm font-medium text-gray-700">
                Vehicle <span class="text-red-500">*</span>
            </label>

            <select name="vehicle_id" id="vehicle_id" x-model="vehicleId"
                @change="vehicleChanged()" required
                class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-gray-500 focus:outline-none">
                <option value="">Select Vehicle</option>

                @foreach ($vehicles as $vehicle)
                    <option value="{{ $vehicle->id }}">
                        {{ $vehicle->vehicle_code }} — {{ $vehicle->name }}
                        @if ($vehicle->registration_number)
                            ({{ $vehicle->registration_number }})
                        @endif
                    </option>
                @endforeach
            </select>

            @error('vehicle_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="inspection_date" class="mb-1.5 block text-sm font-medium text-gray-700">
                Inspection Date <span class="text-red-500">*</span>
            </label>

            <input type="date" name="inspection_date" id="inspection_date"
                value="{{ old('inspection_date', $inspection?->inspection_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                required
                class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-gray-500 focus:outline-none">

            @error('inspection_date')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="inspection_type" class="mb-1.5 block text-sm font-medium text-gray-700">
                Inspection Type <span class="text-red-500">*</span>
            </label>

            <select name="inspection_type" id="inspection_type" required
                class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-gray-500 focus:outline-none">
                <option value="">Select Inspection Type</option>

                @foreach (\App\Enums\InspectionType::cases() as $type)
                    <option value="{{ $type->value }}"
                        @selected(old('inspection_type', $inspection?->inspection_type?->value) === $type->value)>
                        {{ $type->label() }}
                    </option>
                @endforeach
            </select>

            @error('inspection_type')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="current_kilometers" class="mb-1.5 block text-sm font-medium text-gray-700">
                Inspection Kilometer (KM) <span class="text-red-500">*</span>
            </label>

            <input type="number" name="current_kilometers" id="current_kilometers"
                value="{{ old('current_kilometers', $inspection?->current_kilometers) }}"
                min="0" step="1" required placeholder="Enter current kilometer reading"
                class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-gray-500 focus:outline-none">

            @error('current_kilometers')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700">Inspector</label>

            <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-700">
                {{ $inspection?->inspector?->name ?? auth()->user()->name }}
            </div>
            <p class="mt-1 text-xs text-gray-500">Automatically assigned from your account.</p>
        </div>

        <div class="sm:col-span-2">
            <label for="remark" class="mb-1.5 block text-sm font-medium text-gray-700">
                Remark
            </label>

            <textarea name="remark" id="remark" rows="3"
                placeholder="Additional inspection remarks..."
                class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-gray-500 focus:outline-none">{{ old('remark', $inspection?->remark) }}</textarea>

            @error('remark')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
</section>