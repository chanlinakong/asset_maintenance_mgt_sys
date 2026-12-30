@extends('layouts.app')

@section('title', 'Cranes')

@section('content')
    <div class="mx-auto max-w-7xl">

        {{-- Page Header --}}
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Cranes</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Manage and monitor customer cranes.
                </p>
            </div>

            @if (auth()->user()->role->value === 'admin')
                <a href="{{ route('cranes.create') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-blue-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                    </svg>
                    Add Crane
                </a>
            @endif
        </div>

        {{-- Success / Error Messages --}}
        @if (session('success'))
            <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        {{-- Filters --}}
        <div class="mb-5 rounded-xl bg-white p-4 shadow-sm">
            <form id="crane-filter-form" method="GET" action="{{ route('cranes.index') }}">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

                    {{-- Search --}}
                    <div class="lg:col-span-2">
                        <label for="crane-search" class="mb-1 block text-sm font-medium text-gray-700">
                            Search
                        </label>

                        <div class="relative">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35" />
                            </svg>

                            <input type="search" id="crane-search" name="search" value="{{ request('search') }}"
                                placeholder="Search crane code, name, model..."
                                class="w-full rounded-lg border border-gray-300 py-2.5 pl-9 pr-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        </div>
                    </div>

                    {{-- Crane Type --}}
                    <div>
                        <label for="crane-type-filter" class="mb-1 block text-sm font-medium text-gray-700">
                            Crane Type
                        </label>

                        <select id="crane-type-filter" name="crane_type"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            <option value="">All Types</option>
                            @foreach (\App\Models\Crane::CRANE_TYPES as $type)
                                <option value="{{ $type }}" @selected(request('crane_type') === $type)>
                                    {{ $type }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Status --}}
                    <div>
                        <label for="crane-status-filter" class="mb-1 block text-sm font-medium text-gray-700">
                            Status
                        </label>

                        <select id="crane-status-filter" name="status"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            <option value="">All Statuses</option>
                            <option value="active" @selected(request('status') === 'active')>
                                Active
                            </option>
                            <option value="maintenance" @selected(request('status') === 'maintenance')>
                                Maintenance
                            </option>
                            <option value="out_of_service" @selected(request('status') === 'out_of_service')>
                                Out of Service
                            </option>
                        </select>
                    </div>

                    {{-- Customer --}}
                    <div class="sm:col-span-2">
                        <label for="crane-customer-filter" class="mb-1 block text-sm font-medium text-gray-700">
                            Customer
                        </label>

                        <select id="crane-customer-filter" name="customer_id"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            <option value="">All Customers</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" @selected((string) request('customer_id') === (string) $customer->id)>
                                    {{ $customer->customer_code }} - {{ $customer->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Actions --}}
                    <div class="flex items-end gap-2 sm:col-span-2">
                        <button type="submit"
                            class="inline-flex flex-1 items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700">
                            Apply Filters
                        </button>

                        <a href="{{ route('cranes.index') }}" id="crane-reset-filters"
                            class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Reset
                        </a>
                    </div>

                </div>
            </form>
        </div>

        {{-- Crane Table / Mobile Cards --}}
        <div id="crane-table-container">
            @include('cranes.partials.table')
        </div>

    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('crane-filter-form');
            const container = document.getElementById('crane-table-container');
            const searchInput = document.getElementById('crane-search');
            const resetLink = document.getElementById('crane-reset-filters');

            if (!form || !container) return;

            let searchTimer = null;
            let activeController = null;

            async function loadCranes(url, updateHistory = true) {
                if (activeController) {
                    activeController.abort();
                }

                activeController = new AbortController();

                const requestUrl = new URL(url, window.location.origin);

                container.classList.add('opacity-50', 'pointer-events-none');

                try {
                    const response = await fetch(requestUrl, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'text/html',
                        },
                        signal: activeController.signal,
                    });

                    if (!response.ok) {
                        throw new Error('Unable to load cranes.');
                    }

                    const html = await response.text();
                    container.innerHTML = html;

                    if (updateHistory) {
                        window.history.pushState({}, '', requestUrl);
                    }
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        console.error(error);
                    }
                } finally {
                    container.classList.remove('opacity-50', 'pointer-events-none');
                }
            }

            function getFilterUrl() {
                const params = new URLSearchParams(new FormData(form));
                params.delete('page');

                return `${form.action}?${params.toString()}`;
            }

            form.addEventListener('submit', (event) => {
                event.preventDefault();
                loadCranes(getFilterUrl());
            });

            searchInput?.addEventListener('input', () => {
                clearTimeout(searchTimer);

                searchTimer = setTimeout(() => {
                    loadCranes(getFilterUrl());
                }, 400);
            });

            form.querySelectorAll('select').forEach((select) => {
                select.addEventListener('change', () => {
                    loadCranes(getFilterUrl());
                });
            });

            resetLink?.addEventListener('click', (event) => {
                event.preventDefault();
                form.reset();
                loadCranes(resetLink.href);
            });

            // AJAX pagination
            container.addEventListener('click', (event) => {
                const link = event.target.closest('a');

                if (!link || !link.closest('.crane-pagination')) return;

                event.preventDefault();
                loadCranes(link.href);
            });

            // Browser Back / Forward
            window.addEventListener('popstate', () => {
                const url = new URL(window.location.href);

                form.querySelectorAll('[name]').forEach((field) => {
                    field.value = url.searchParams.get(field.name) ?? '';
                });

                loadCranes(url, false);
            });
        });
    </script>
@endpush
