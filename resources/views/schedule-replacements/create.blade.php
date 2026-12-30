@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">

        <div class="mb-6">
            <h1 class="text-xl font-semibold text-gray-900">
                Create Schedule Replacement
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Record replacement work and the parts used.
            </p>
        </div>

        {{-- Vehicle selection: GET request, separate from the POST form --}}
        <section class="mb-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-gray-900">
                Select Vehicle
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Select a vehicle to load its replacement checklist.
            </p>

            <form method="GET" action="{{ route('schedule-replacements.create') }}" class="mt-4 max-w-xl">
                <label for="asset_id" class="mb-1.5 block text-sm font-medium text-gray-700">
                    Vehicle <span class="text-red-500">*</span>
                </label>

                <select id="asset_id" name="asset_id" required onchange="this.form.requestSubmit()"
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select a vehicle</option>

                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}" @selected((string) ($assetId ?? request('asset_id')) === (string) $vehicle->id)>
                            {{ $vehicle->vehicle_code }}
                            — {{ $vehicle->vehicle_name ?? $vehicle->name }}
                        </option>
                    @endforeach
                </select>

                @error('asset_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </form>
        </section>

        @if ($asset)
            @include('schedule-replacements.partials.form', [
                'scheduleReplacement' => null,
                'isEdit' => false,
                'asset' => $asset,
                'checklistItems' => $checklistItems,
                'parts' => $parts,
                'warehouses' => $warehouses,
                'oldResults' => $oldResults ?? old('results', []),
            ])
        @endif

    </div>
@endsection
