<section class="overflow-hidden rounded-xl bg-white shadow-sm">
    <div class="border-b border-gray-200 px-5 py-4 sm:px-6">
        <h2 class="font-semibold text-gray-900">Inspection Information</h2>
        <p class="mt-1 text-sm text-gray-500">
            Basic information about this inspection.
        </p>
    </div>

    <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">

        {{-- Inspection asset type --}}
        <input type="hidden" name="asset_type" value="{{ $assetType }}">

        @if ($assetType === \App\Models\Inspection::ASSET_TYPE_VEHICLE)

            <div class="sm:col-span-2">
                <label for="vehicle_id" class="mb-1.5 block text-sm font-medium text-gray-700">
                    Vehicle <span class="text-red-500">*</span>
                </label>

                @if ($isEdit)

                    {{-- Preserve the original assigned vehicle --}}
                    <input type="hidden" name="vehicle_id" value="{{ $inspection->vehicle_id }}">

                    <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-700">
                        {{ $inspection->vehicle?->vehicle_code ?? 'Vehicle not found' }}
                        —
                        {{ $inspection->vehicle?->name ?? '' }}

                        @if ($inspection->vehicle?->registration_number)
                            ({{ $inspection->vehicle->registration_number }})
                        @endif

                        @if ($inspection->vehicle?->trashed())
                            <span class="ml-2 text-red-600">(Deleted)</span>
                        @endif
                    </div>

                    <p class="mt-1 text-xs text-gray-500">
                        The vehicle assigned to an inspection cannot be changed after the draft is created.
                    </p>
                @else
                    {{-- Select vehicle when creating a new inspection --}}
                    <select name="vehicle_id" id="vehicle_id" x-model="assetId" @change="assetChanged()" required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-gray-500 focus:outline-none">
                        <option value="">Select Vehicle</option>

                        @foreach ($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((string) old('vehicle_id') === (string) $vehicle->id)>
                                {{ $vehicle->vehicle_code }} — {{ $vehicle->name }}

                                @if ($vehicle->registration_number)
                                    ({{ $vehicle->registration_number }})
                                @endif
                            </option>
                        @endforeach
                    </select>

                @endif

                @error('vehicle_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @elseif ($assetType === \App\Models\Inspection::ASSET_TYPE_CRANE)
            <input type="hidden" name="crane_type" value="{{ $craneType }}">

            <div class="sm:col-span-2">
                <label for="crane_id" class="mb-1.5 block text-sm font-medium text-gray-700">
                    {{ $craneType }} Crane <span class="text-red-500">*</span>
                </label>

                @if ($isEdit)
                    <input type="hidden" name="crane_id" value="{{ $inspection->crane_id }}">

                    <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-700">
                        {{ $inspection->crane?->crane_code }}
                        — {{ $inspection->crane?->crane_name }}
                        ({{ $inspection->crane?->crane_type ?? $craneType }})
                    </div>
                    <p class="mt-1 text-xs text-gray-500">
                        The asset assigned to an inspection cannot be changed after the draft is created.
                    </p>
                @else
                    <select name="crane_id" id="crane_id" x-model="assetId" @change="assetChanged()" required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-gray-500 focus:outline-none">
                        <option value="">Select {{ $craneType }} Crane</option>

                        @foreach ($cranes as $crane)
                            <option value="{{ $crane->id }}" @selected((string) old('crane_id') === (string) $crane->id)>
                                {{ $crane->crane_code }} — {{ $crane->crane_name }}
                                @if ($crane->serial_number)
                                    ({{ $crane->serial_number }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                @endif

                @error('crane_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror

                @error('crane_type')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

        @endif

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

            <select name="inspection_type" id="inspection_type" x-model="inspectionType"
                @change="inspectionTypeChanged()" required @if ($isEdit && $assetType === \App\Models\Inspection::ASSET_TYPE_CRANE) disabled @endif
                class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm
                    focus:border-blue-500 focus:ring-blue-500
                    disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-600">
                <option value="">Select inspection type</option>

                @foreach (\App\Enums\InspectionType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(old('inspection_type', $inspection?->inspection_type ?? ($inspectionType ?? '')) === $type->value)>
                        {{ $type->label() }}
                    </option>
                @endforeach
            </select>

            {{-- Disabled controls are not submitted with the form. --}}
            @if ($isEdit && $assetType === \App\Models\Inspection::ASSET_TYPE_CRANE)
                <input type="hidden" name="inspection_type" value="{{ $inspection->inspection_type }}">
            @endif

            @error('inspection_type')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        @if ($assetType === \App\Models\Inspection::ASSET_TYPE_VEHICLE)
            <div>
                <label for="current_kilometers" class="mb-1.5 block text-sm font-medium text-gray-700">
                    Inspection Kilometer (KM) <span class="text-red-500">*</span>
                </label>

                <input type="number" name="current_kilometers" id="current_kilometers"
                    value="{{ old('current_kilometers', $inspection?->current_kilometers) }}" min="0"
                    step="1" required placeholder="Enter current kilometer reading"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-gray-500 focus:outline-none">

                @error('current_kilometers')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @endif

        <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                Inspector
            </label>

            <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-700">
                {{ $inspection?->inspector?->name ?? auth()->user()->name }}
            </div>

            <p class="mt-1 text-xs text-gray-500">
                Automatically assigned from your account.
            </p>
        </div>

        <div class="sm:col-span-2">
            <label for="remark" class="mb-1.5 block text-sm font-medium text-gray-700">
                Remark
            </label>

            <textarea name="remark" id="remark" rows="3" placeholder="Additional inspection remarks..."
                class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-gray-500 focus:outline-none">{{ old('remark', $inspection?->remark) }}</textarea>

            @error('remark')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
</section>
