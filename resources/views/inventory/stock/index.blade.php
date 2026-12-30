@extends('layouts.app')

@section('title', 'Stock Overview')

@section('content')
    <div class="space-y-6">

        {{-- Page header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    Stock Overview
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Monitor spare part availability and inventory valuation.
                </p>
            </div>

            <a href="{{ route('inventory.transactions.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-gray-800">

                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M8 7h12m0 0-4-4m4 4-4 4M16 17H4m0 0 4 4m-4-4 4-4" />
                </svg>

                View Transactions
            </a>
        </div>

        {{-- Main container --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            {{-- Filters --}}
            <div class="border-b border-gray-200 p-4 sm:p-6">

                <form id="stock-filter-form" action="{{ route('inventory.stock.index') }}" method="GET">

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">

                        {{-- Search --}}
                        <input type="search" id="search" name="search" value="{{ $filters['search'] }}"
                            placeholder="Search part name or barcode..."
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 placeholder-gray-400 focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500">

                        {{-- Warehouse --}}
                        <select id="warehouse_id" name="warehouse_id"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500">

                            <option value="">All Warehouses</option>

                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" @selected((string) $filters['warehouse_id'] === (string) $warehouse->id)>
                                    {{ $warehouse->name }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Stock status --}}
                        <select id="stock_status" name="stock_status"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500">

                            <option value="all" @selected($filters['stock_status'] === 'all')>
                                All Stock
                            </option>

                            <option value="in_stock" @selected($filters['stock_status'] === 'in_stock')>
                                In Stock
                            </option>

                            <option value="out_of_stock" @selected($filters['stock_status'] === 'out_of_stock')>
                                Out of Stock
                            </option>
                        </select>

                        {{-- Filter actions --}}
                        <div class="flex gap-2">

                            <button type="submit"
                                class="flex-1 rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-gray-800">
                                Search
                            </button>

                            <a id="stock-clear-link" href="{{ route('inventory.stock.index') }}"
                                class="{{ $filters['search'] || $filters['warehouse_id'] || ($filters['stock_status'] ?? 'all') !== 'all' ? '' : 'hidden' }} rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-50">
                                Clear
                            </a>

                        </div>
                    </div>
                </form>
            </div>

            {{-- AJAX results --}}
            <div id="stock-results" class="overflow-x-auto" aria-live="polite">
                @include('inventory.stock.partials.results')
            </div>

        </div>
    </div>
@endsection

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('stock-filter-form');
        const results = document.getElementById('stock-results');
        const clearLink = document.getElementById('stock-clear-link');

        if (!form || !results || !clearLink) return;

        let activeController = null;

        const filterNames = [
            'search',
            'warehouse_id',
            'stock_status'
        ];

        function updateFilterFields(url) {
            const targetUrl = new URL(url, window.location.origin);

            filterNames.forEach(name => {
                const field = form.elements.namedItem(name);

                if (field) {
                    field.value = targetUrl.searchParams.get(name) ??
                        (name === 'stock_status' ? 'all' : '');
                }
            });

            const hasFilters =
                (targetUrl.searchParams.get('search') || '').trim() !== '' ||
                (targetUrl.searchParams.get('warehouse_id') || '').trim() !== '' ||
                (targetUrl.searchParams.get('stock_status') || 'all') !== 'all';

            clearLink.classList.toggle('hidden', !hasFilters);
        }

        function getFilterUrl() {
            const params = new URLSearchParams();

            for (const [key, value] of new FormData(form).entries()) {
                const normalizedValue = String(value).trim();

                if (normalizedValue !== '' &&
                    !(key === 'stock_status' && normalizedValue === 'all')) {
                    params.set(key, normalizedValue);
                }
            }

            const url = new URL(form.action, window.location.origin);
            url.search = params.toString();

            return url;
        }

        async function loadStock(url, updateHistory = true) {
            const targetUrl = new URL(url, window.location.origin);

            activeController?.abort();

            const controller = new AbortController();
            activeController = controller;

            results.classList.add('opacity-50', 'pointer-events-none');

            try {
                const response = await fetch(targetUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    },
                    signal: controller.signal,
                });

                if (!response.ok) {
                    throw new Error('Unable to load stock overview.');
                }

                const html = await response.text();

                if (activeController !== controller) return;

                results.innerHTML = html;

                updateFilterFields(targetUrl);

                if (updateHistory) {
                    window.history.pushState({}, '', targetUrl);
                }

            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error(error);
                    window.location.href = targetUrl.href;
                }
            } finally {
                if (activeController === controller) {
                    activeController = null;
                    results.classList.remove('opacity-50', 'pointer-events-none');
                }
            }
        }

        // Search and filter submission.
        form.addEventListener('submit', event => {
            event.preventDefault();
            loadStock(getFilterUrl());
        });

        // Clear filters.
        clearLink.addEventListener('click', event => {
            event.preventDefault();

            form.reset();

            form.elements.namedItem('search').value = '';
            form.elements.namedItem('warehouse_id').value = '';
            form.elements.namedItem('stock_status').value = 'all';

            loadStock(clearLink.href);
        });

        // AJAX pagination.
        results.addEventListener('click', event => {
            const link = event.target.closest(
                'nav[role="navigation"] a'
            );

            if (!link || !results.contains(link)) return;

            if (
                link.target === '_blank' ||
                event.ctrlKey ||
                event.metaKey ||
                event.shiftKey ||
                event.altKey
            ) {
                return;
            }

            const targetUrl = new URL(link.href, window.location.origin);

            if (targetUrl.origin !== window.location.origin) return;

            event.preventDefault();
            loadStock(targetUrl);
        });

        // Browser back and forward.
        window.addEventListener('popstate', () => {
            updateFilterFields(window.location.href);
            loadStock(window.location.href, false);
        });
    });
</script>
