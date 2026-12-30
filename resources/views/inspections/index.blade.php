@extends('layouts.app')

@section('title', 'Inspections')

@section('content')
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    Vehicle Inspections
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Manage and track vehicle inspection records.
                </p>
            </div>

            @can('create', App\Models\Inspection::class)
                <a href="{{ route('inspections.create', [
                    'asset_type' => 'vehicle',
                ]) }}"
                    class="inline-flex items-center justify-center gap-2 rounded-lg
            bg-gray-900 px-4 py-2.5 text-sm font-medium text-white
            transition hover:bg-gray-700">

                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                    </svg>

                    New Vehicle Inspection
                </a>
            @endcan
        </div>

        {{-- Flash messages --}}
        @if (session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">

            @php
                $summaryCards = [
                    [
                        'label' => 'Total Inspections',
                        'value' => $summary['total'],
                        'status' => '',
                        'color' => 'blue',
                        'icon' => 'clipboard',
                    ],
                    [
                        'label' => 'Draft',
                        'value' => $summary['draft'],
                        'status' => 'draft',
                        'color' => 'gray',
                        'icon' => 'file',
                    ],
                    [
                        'label' => 'Pending Reviews',
                        'value' => $summary['submitted'],
                        'status' => 'submitted',
                        'color' => 'amber',
                        'icon' => 'clock',
                    ],
                    [
                        'label' => 'Returned',
                        'value' => $summary['returned'],
                        'status' => 'returned',
                        'color' => 'orange',
                        'icon' => 'rotate',
                    ],
                    [
                        'label' => 'Maintenance Required',
                        'value' => $summary['maintenance_required'],
                        'status' => 'maintenance_required',
                        'color' => 'red',
                        'icon' => 'wrench',
                    ],
                ];

                $cardColors = [
                    'blue' => [
                        'icon' => 'bg-blue-50 text-blue-700',
                        'hover' => 'hover:border-blue-300',
                        'label' => 'group-hover:text-blue-700',
                        'focus' => 'focus-visible:ring-blue-500',
                    ],
                    'gray' => [
                        'icon' => 'bg-gray-100 text-gray-700',
                        'hover' => 'hover:border-gray-300',
                        'label' => 'group-hover:text-gray-700',
                        'focus' => 'focus-visible:ring-gray-400',
                    ],
                    'amber' => [
                        'icon' => 'bg-amber-50 text-amber-700',
                        'hover' => 'hover:border-amber-300',
                        'label' => 'group-hover:text-amber-700',
                        'focus' => 'focus-visible:ring-amber-500',
                    ],
                    'orange' => [
                        'icon' => 'bg-orange-50 text-orange-700',
                        'hover' => 'hover:border-orange-300',
                        'label' => 'group-hover:text-orange-700',
                        'focus' => 'focus-visible:ring-orange-500',
                    ],
                    'red' => [
                        'icon' => 'bg-red-50 text-red-700',
                        'hover' => 'hover:border-red-300',
                        'label' => 'group-hover:text-red-700',
                        'focus' => 'focus-visible:ring-red-500',
                    ],
                ];
            @endphp

            @foreach ($summaryCards as $card)
                <a href="{{ route('inspections.index', $card['status'] ? ['status' => $card['status']] : []) }}"
                    class="group rounded-xl border border-gray-200 bg-white p-4 shadow-sm
                                                                                           transition-all duration-200 ease-in-out
                                                                                           {{ $cardColors[$card['color']]['hover'] }}
                                                                                           hover:bg-white hover:shadow-md
                                                                                           focus:bg-white focus:outline-none focus-visible:ring-2
                                                                                           focus-visible:ring-offset-2
                                                                                           {{ $cardColors[$card['color']]['focus'] }}">

                    <div class="flex items-center justify-between gap-3">

                        <p
                            class="text-sm font-medium text-gray-500 transition-colors duration-200
                                                                                                              {{ $cardColors[$card['color']]['label'] }}">
                            {{ $card['label'] }}
                        </p>

                        {{-- Icon --}}
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg
                                                                                                                                                 {{ $cardColors[$card['color']]['icon'] }}
                                                                                                                                                 transition-transform duration-200
                                                                                                                                                 group-hover:scale-105">

                            @if ($card['icon'] === 'clipboard')
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 5a2 2 0 012-2h2a2 2 0 012 2v2H9V5zM9 12h6m-6 4h6" />
                                </svg>
                            @elseif($card['icon'] === 'clock')
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.8">
                                    <circle cx="12" cy="12" r="9" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                                </svg>
                            @elseif($card['icon'] === 'wrench')
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M14.7 6.3a5 5 0 00-6.4 6.4L3 18l3 3 5.3-5.3a5 5 0 006.4-6.4l-3 3-3-3 3-3z" />
                                </svg>
                            @elseif($card['icon'] === 'rotate')
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7v5h-5M4 17v-5h5" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M5.6 9a7 7 0 0111.6-2L20 12M4 12l2.8 5a7 7 0 0011.6-2" />
                                </svg>
                            @else
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 2v6h6M8 13h8M8 17h8" />
                                </svg>
                            @endif

                        </span>
                    </div>

                    {{-- Value --}}
                    <p class="mt-3 text-2xl font-bold tracking-tight text-gray-900">
                        {{ number_format($card['value']) }}
                    </p>

                </a>
            @endforeach

        </div>

        {{-- Main table container --}}
        <div class="overflow-hidden rounded-xl bg-white shadow-sm">

            {{-- Filters --}}
            <div class="border-b border-gray-200 p-4 sm:p-6">
                <form method="GET" action="{{ route('inspections.index') }}" id="inspection-filter-form">

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">

                        {{-- Search --}}
                        <div class="lg:col-span-2">
                            <input type="search" name="search" value="{{ $filters['search'] }}"
                                placeholder="Search inspection no., vehicle, or vehicle code..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2
                            focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500">
                        </div>

                        {{-- Status --}}
                        <select name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                            <option value="">All Statuses</option>

                            @foreach ($statuses as $inspectionStatus)
                                <option value="{{ $inspectionStatus->value }}" @selected($filters['status'] === $inspectionStatus->value)>
                                    {{ $inspectionStatus->label() }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Asset Type --}}
                        <input type="hidden" name="asset_type" value="vehicle">

                        {{-- From Date --}}
                        <div>
                            <label for="inspection-from" class="mb-1 block text-xs font-medium text-gray-600">
                                From Date
                            </label>

                            <input type="date" id="inspection-from" name="from" value="{{ $filters['from'] }}"
                                max="{{ $filters['to'] }}" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                        </div>

                        {{-- To Date --}}
                        <div>
                            <label for="inspection-to" class="mb-1 block text-xs font-medium text-gray-600">
                                To Date
                            </label>

                            <input type="date" id="inspection-to" name="to" value="{{ $filters['to'] }}"
                                min="{{ $filters['from'] }}" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                        </div>

                        {{-- Inspector --}}
                        <select name="inspector_id" class="w-full rounded-lg border border-gray-300 px-3 py-2">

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
                            class="rounded-lg bg-gray-900 px-5 py-2 text-sm font-medium text-white transition hover:bg-gray-700">
                            Search
                        </button>

                        <a id="inspection-clear-link" href="{{ route('inspections.index') }}"
                            class="{{ collect($filters)->filter(fn($value) => filled($value))->isNotEmpty() ? '' : 'hidden' }}
                                                                                       rounded-lg border border-gray-300 px-5 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                            Clear
                        </a>
                    </div>
                </form>
            </div>

            {{-- AJAX table --}}
            <div id="inspection-table-data" class="overflow-x-auto">
                @include('inspections.partials.table')
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('inspection-filter-form');
            const results = document.getElementById('inspection-table-data');
            const clearLink = document.getElementById('inspection-clear-link');
            const hasFilters = [
                'search',
                'status',
                'from',
                'to',
                'inspector_id'
            ].some(key => (params.get(key) || '').trim() !== '');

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
                        throw new Error('Unable to load inspections.');
                    }

                    results.innerHTML = await response.text();

                    const params = targetUrl.searchParams;

                    for (const field of form.elements) {
                        if (!field.name) continue;
                        field.value = params.get(field.name) || '';
                    }

                    const hasFilters = [
                        'search', 'status', 'inspection_type',
                        'from', 'to', 'inspector_id'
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
@endpush
