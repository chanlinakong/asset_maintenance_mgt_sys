@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">

        <div class="mb-6">
            <h1 class="text-xl font-semibold text-gray-900">
                Edit Schedule Replacement
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Update the replacement record and its checklist details.
            </p>
        </div>

        @include('schedule-replacements.partials.form', [
            'scheduleReplacement' => $scheduleReplacement,
            'isEdit' => true,
            'asset' => $asset,
            'checklistItems' => collect(),
            'parts' => $parts,
            'warehouses' => $warehouses,
            'oldResults' => $oldResults ?? [],
        ])

    </div>
@endsection
