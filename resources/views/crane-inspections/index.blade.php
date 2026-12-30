@extends('layouts.app')

@section('title', 'Crane Inspections')

@section('content')
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    Crane Inspections
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Manage and track FCC and TCC crane inspection records.
                </p>
            </div>

            @can('create', App\Models\Inspection::class)
                <div class="flex flex-wrap items-center gap-2">

                    {{-- FCC Inspection --}}
                    <a href="{{ route('inspections.create', [
                        'asset_type' => 'crane',
                        'crane_type' => 'FCC',
                    ]) }}"
                        class="inline-flex items-center justify-center gap-2
                        rounded-lg bg-gray-900 px-4 py-2.5 text-sm
                        font-medium text-white transition hover:bg-gray-700">

                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                        </svg>

                        FCC Inspection
                    </a>

                    {{-- TCC Inspection --}}
                    <a href="{{ route('inspections.create', [
                        'asset_type' => 'crane',
                        'crane_type' => 'TCC',
                    ]) }}"
                        class="inline-flex items-center justify-center gap-2
                        rounded-lg border border-gray-300 bg-white
                        px-4 py-2.5 text-sm font-medium text-gray-700
                        transition hover:bg-gray-50">

                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                        </svg>

                        TCC Inspection
                    </a>

                </div>
            @endcan
        </div>

        {{-- Flash messages --}}
        @if (session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50
                px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg border border-red-200 bg-red-50
                px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        {{-- Summary Cards --}}
        {{-- Reuse the same summary-card section from inspections/index.blade.php --}}

        {{-- Main table --}}
        <div class="overflow-hidden rounded-xl bg-white shadow-sm">

            {{-- Filters --}}
            <div class="border-b border-gray-200 p-4 sm:p-6">

                <form method="GET" action="{{ route('crane-inspections.index') }}" id="crane-inspection-filter-form">

                    <input type="hidden" name="asset_type" value="crane">

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">

                        {{-- Search --}}
                        <div class="lg:col-span-2">
                            <input type="search" name="search" value="{{ $filters['search'] }}"
                                placeholder="Search inspection no., crane, or crane code..."
                                class="w-full rounded-lg border border-gray-300
                                px-3 py-2 focus:border-gray-500
                                focus:outline-none focus:ring-1 focus:ring-gray-500">
                        </div>

                        {{-- Status --}}
                        <select name="status"
                            class="w-full rounded-lg border border-gray-300
                            px-3 py-2 focus:border-gray-500 focus:outline-none">

                            <option value="">All Statuses</option>

                            @foreach ($statuses as $inspectionStatus)
                                <option value="{{ $inspectionStatus->value }}" @selected($filters['status'] === $inspectionStatus->value)>
                                    {{ $inspectionStatus->label() }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Crane Type --}}
                        <select name="crane_type"
                            class="w-full rounded-lg border border-gray-300
                            px-3 py-2 focus:border-gray-500 focus:outline-none">

                            <option value="">All Crane Types</option>
                            <option value="FCC" @selected(($filters['craneType'] ?? '') === 'FCC')>
                                FCC
                            </option>
                            <option value="TCC" @selected(($filters['craneType'] ?? '') === 'TCC')>
                                TCC
                            </option>
                        </select>

                        {{-- Inspection Type --}}
                        <select name="inspection_type"
                            class="w-full rounded-lg border border-gray-300
                            px-3 py-2 focus:border-gray-500 focus:outline-none">

                            <option value="">All Inspection Types</option>

                            @foreach ($inspectionTypes as $inspectionType)
                                <option value="{{ $inspectionType->value }}" @selected($filters['inspectionType'] === $inspectionType->value)>
                                    {{ $inspectionType->label() }}
                                </option>
                            @endforeach
                        </select>

                        {{-- From Date --}}
                        <div>
                            <label for="crane-inspection-from" class="mb-1 block text-xs font-medium text-gray-600">
                                From Date
                            </label>

                            <input type="date" id="crane-inspection-from" name="from" value="{{ $filters['from'] }}"
                                max="{{ $filters['to'] }}" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                        </div>

                        {{-- To Date --}}
                        <div>
                            <label for="crane-inspection-to" class="mb-1 block text-xs font-medium text-gray-600">
                                To Date
                            </label>

                            <input type="date" id="crane-inspection-to" name="to" value="{{ $filters['to'] }}"
                                min="{{ $filters['from'] }}" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                        </div>

                        {{-- Inspector --}}
                        <select name="inspector_id"
                            class="w-full rounded-lg border border-gray-300
                            px-3 py-2 focus:border-gray-500 focus:outline-none">

                            <option value="">All Inspectors</option>

                            @foreach ($inspectors as $inspector)
                                <option value="{{ $inspector->id }}" @selected((string) $filters['inspectorId'] === (string) $inspector->id)>
                                    {{ $inspector->name }}
                                </option>
                            @endforeach
                        </select>

                    </div>

                    <div class="mt-4 flex flex-wrap justify-end gap-2">

                        <button type="submit"
                            class="rounded-lg bg-gray-900 px-5 py-2
                            text-sm font-medium text-white hover:bg-gray-700">
                            Search
                        </button>

                        <a href="{{ route('crane-inspections.index') }}" id="crane-inspection-clear-link"
                            class="rounded-lg border border-gray-300 px-5 py-2
                            text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Clear
                        </a>

                    </div>
                </form>
            </div>

            {{-- AJAX table --}}
            <div id="crane-inspection-table-data" class="overflow-x-auto">
                @include('inspections.partials.table')
            </div>

        </div>
    </div>
@endsection

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('crane-inspection-filter-form');
        const results = document.getElementById('crane-inspection-table-data');
        const clearLink = document.getElementById('crane-inspection-clear-link');

        if (!form || !results) return;

        async function loadInspections(url, updateHistory = true) {
            const targetUrl = new URL(url, window.location.origin);

            results.classList.add('opacity-50', 'pointer-events-none');

            try {
                const response = await fetch(targetUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html'
                    }
                });

                if (!response.ok) {
                    throw new Error('Unable to load crane inspections.');
                }

                results.innerHTML = await response.text();

                const params = targetUrl.searchParams;

                for (const field of form.elements) {
                    if (!field.name) continue;
                    field.value = params.get(field.name) || '';
                }

                const hasFilters = [
                    'search',
                    'status',
                    'inspection_type',
                    'crane_type',
                    'from',
                    'to',
                    'inspector_id'
                ].some(key => (params.get(key) || '').trim() !== '');

                clearLink?.classList.toggle('hidden', !hasFilters);

                if (updateHistory) {
                    history.pushState({}, '', targetUrl);
                }

            } catch (error) {
                window.location.href = targetUrl.href;
            } finally {
                results.classList.remove('opacity-50', 'pointer-events-none');
            }
        }

        form.addEventListener('submit', event => {
            event.preventDefault();

            const url = new URL(form.action, window.location.origin);
            url.search = new URLSearchParams(new FormData(form)).toString();

            loadInspections(url);
        });

        clearLink?.addEventListener('click', event => {
            event.preventDefault();
            form.reset();

            loadInspections(clearLink.href);
        });

        results.addEventListener('click', event => {
            const link = event.target.closest('nav[role="navigation"] a');

            if (!link || !results.contains(link)) return;

            if (
                link.target === '_blank' ||
                event.ctrlKey ||
                event.metaKey ||
                event.shiftKey ||
                event.altKey
            ) return;

            const url = new URL(link.href, window.location.origin);

            if (url.origin !== window.location.origin) return;

            event.preventDefault();

            loadInspections(url);
        });

        window.addEventListener('popstate', () => {
            loadInspections(window.location.href, false);
        });
    });
</script>
