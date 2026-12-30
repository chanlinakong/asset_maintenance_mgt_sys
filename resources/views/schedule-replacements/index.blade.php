@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">
                    Schedule Replacements
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Manage and review asset replacement activities.
                </p>
            </div>

            <a href="{{ route('schedule-replacements.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                </svg>
                New Schedule Replacement
            </a>
        </div>

        <form action="{{ route('schedule-replacements.index') }}" method="GET"
            class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div class="sm:col-span-2">
                    <label for="search" class="mb-1.5 block text-xs font-medium text-gray-700">
                        Search
                    </label>
                    <input type="search" id="search" name="search" value="{{ request('search') }}"
                        placeholder="Record number or asset..."
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-xs font-medium text-gray-700">
                        Status
                    </label>
                    <select id="status" name="status"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All statuses</option>
                        @foreach (['draft', 'submitted', 'returned', 'approved'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>
                                {{ ucfirst($status) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="date_from" class="mb-1.5 block text-xs font-medium text-gray-700">
                        Performed From
                    </label>
                    <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label for="date_to" class="mb-1.5 block text-xs font-medium text-gray-700">
                        Performed To
                    </label>
                    <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
            </div>

            <div class="mt-4 flex flex-wrap justify-end gap-2">
                <a href="{{ route('schedule-replacements.index') }}"
                    class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Clear
                </a>

                <button type="submit"
                    class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                    Apply Filters
                </button>
            </div>
        </form>

        @include('schedule-replacements.partials.table', [
            'scheduleReplacements' => $scheduleReplacements,
        ])

    </div>
@endsection
