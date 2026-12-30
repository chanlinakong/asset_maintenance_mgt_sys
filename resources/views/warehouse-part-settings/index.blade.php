@extends('layouts.app')

@section('title', 'Warehouse Part Settings')

@section('content')
    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    Warehouse Part Settings
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Configure stock limits and replenishment levels for each warehouse.
                </p>
            </div>

            <a href="{{ route('warehouse-part-settings.create') }}"
                class="inline-flex items-center justify-center rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                Add Setting
            </a>

        </div>

        {{-- Flash Messages --}}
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

        {{-- Filters --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">

            <form id="settings-filter-form" class="flex flex-col gap-3 md:flex-row">

                <div class="flex-1">
                    <label for="search" class="sr-only">
                        Search
                    </label>

                    <input type="search" name="search" id="search" value="{{ $search }}"
                        placeholder="Search warehouse, part name or part code..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">
                </div>

                <div class="w-full md:w-64">
                    <label for="warehouse_id" class="sr-only">
                        Warehouse
                    </label>

                    <select name="warehouse_id" id="warehouse_id"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">
                        <option value="">All Warehouses</option>

                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected($warehouseId == $warehouse->id)>
                                {{ $warehouse->warehouse_code }} - {{ $warehouse->name }}
                                {{ !$warehouse->is_active ? '(Inactive)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2">

                    <button type="submit"
                        class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                        Search
                    </button>

                    <button type="button" id="clear-filters"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Clear
                    </button>

                </div>

            </form>
        </div>

        {{-- Results --}}
        <div id="settings-results" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            @include('warehouse-part-settings.partials.table')
        </div>

    </div>
@endsection


<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('settings-filter-form');
        const results = document.getElementById('settings-results');
        const searchInput = document.getElementById('search');
        const warehouseSelect = document.getElementById('warehouse_id');
        const clearButton = document.getElementById('clear-filters');

        if (!form || !results) return;

        let debounceTimer = null;

        function getFilterUrl() {
            const params = new URLSearchParams(new FormData(form));

            for (const [key, value] of [...params.entries()]) {
                if (!value) {
                    params.delete(key);
                }
            }

            const queryString = params.toString();

            return queryString ?
                `${form.action || window.location.pathname}?${queryString}` :
                (form.action || window.location.pathname);
        }

        async function loadResults(url = getFilterUrl(), updateHistory = true) {
            try {
                results.classList.add('opacity-50', 'pointer-events-none');

                const response = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    }
                });

                if (!response.ok) {
                    throw new Error('Unable to load warehouse part settings.');
                }

                const html = await response.text();

                results.innerHTML = html;

                if (updateHistory) {
                    window.history.pushState({}, '', url);
                }

            } catch (error) {
                console.error(error);
                alert('Unable to load warehouse part settings. Please try again.');
            } finally {
                results.classList.remove('opacity-50', 'pointer-events-none');
            }
        }

        form.addEventListener('submit', function(event) {
            event.preventDefault();
            loadResults();
        });

        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);

            debounceTimer = setTimeout(function() {
                loadResults();
            }, 400);
        });

        warehouseSelect.addEventListener('change', function() {
            loadResults();
        });

        clearButton.addEventListener('click', function() {
            form.reset();
            loadResults();
        });

        // AJAX pagination
        results.addEventListener('click', function(event) {
            const link = event.target.closest('nav[role="navigation"] a');

            if (!link || !link.href) return;

            event.preventDefault();
            loadResults(link.href);
        });

        // Browser back and forward navigation
        window.addEventListener('popstate', function() {
            loadResults(window.location.href, false);
        });
    });
</script>
