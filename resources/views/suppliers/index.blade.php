@extends('layouts.app')

@section('title', 'Suppliers')

@section('content')

    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h1 class="text-2xl font-bold">
                    Suppliers
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Manage supplier information and contact details.
                </p>
            </div>

            <a href="{{ route('suppliers.create') }}"
                class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                + Add Supplier
            </a>

        </div>

        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="rounded-lg bg-green-50 px-4 py-3 text-green-700">
                {{ session('success') }}
            </div>
        @elseif(session('error'))
            <div class="rounded-lg bg-red-50 px-4 py-3 text-red-700">
                {{ session('error') }}
            </div>
        @endif

        {{-- Table Container --}}
        <div class="overflow-hidden rounded-xl bg-white shadow-sm">

            {{-- Search and Filters --}}
            <div class="p-4 sm:p-6">

                <form method="GET" action="{{ route('suppliers.index') }}" id="suppliers-filter-form">

                    <div class="flex flex-col justify-end gap-3 sm:flex-row sm:items-center">

                        <input type="search" name="search" value="{{ $search }}"
                            placeholder="Search by code, name, phone, tax ID..."
                            class="w-full rounded-lg border border-gray-300 px-4 py-2
                                               focus:border-gray-500 focus:outline-none
                                               sm:max-w-md">

                        <select name="status" class="rounded-lg border border-gray-300 px-4 py-2">

                            <option value="">All Statuses</option>

                            <option value="active" @selected($status === 'active')>
                                Active
                            </option>

                            <option value="inactive" @selected($status === 'inactive')>
                                Inactive
                            </option>

                        </select>

                        <button type="submit" class="rounded-lg bg-gray-900 px-5 py-2 text-white hover:bg-gray-800">
                            Search
                        </button>

                        <a id="suppliers-clear-link" href="{{ route('suppliers.index') }}"
                            class="{{ $search || $status ? '' : 'hidden' }}
                                               rounded-lg border border-gray-300 px-5 py-2
                                               text-center hover:bg-gray-50">
                            Clear
                        </a>

                    </div>

                </form>

            </div>

            {{-- AJAX Table Results --}}
            <div class="overflow-x-auto" id="suppliers-results">

                @include('suppliers.partials.table')

            </div>

        </div>

    </div>

@endsection

<script>
    document.addEventListener('DOMContentLoaded', () => {

        const form = document.getElementById('suppliers-filter-form');
        const results = document.getElementById('suppliers-results');
        const clearLink = document.getElementById('suppliers-clear-link');

        if (!form || !results) return;

        async function loadSuppliers(url, updateHistory = true) {

            const targetUrl = new URL(url, window.location.origin);

            results.style.opacity = '0.5';
            results.style.pointerEvents = 'none';

            try {

                const response = await fetch(targetUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html'
                    }
                });

                if (!response.ok) {
                    throw new Error('Unable to load suppliers.');
                }

                results.innerHTML = await response.text();

                const params = targetUrl.searchParams;

                const search = params.get('search') || '';
                const status = params.get('status') || '';

                const hasFilters =
                    search.trim() !== '' ||
                    status.trim() !== '';

                if (clearLink) {
                    clearLink.classList.toggle('hidden', !hasFilters);
                }

                form.querySelector('[name="search"]').value = search;
                form.querySelector('[name="status"]').value = status;

                if (updateHistory) {
                    history.pushState({}, '', targetUrl);
                }

            } catch (error) {

                window.location.href = targetUrl.href;

            } finally {

                results.style.opacity = '1';
                results.style.pointerEvents = '';

            }
        }

        // Search and status filter.
        form.addEventListener('submit', event => {

            event.preventDefault();

            const url = new URL(form.action, window.location.origin);

            url.search = new URLSearchParams(
                new FormData(form)
            ).toString();

            loadSuppliers(url);

        });

        // Clear filters.
        clearLink?.addEventListener('click', event => {

            event.preventDefault();

            form.querySelector('[name="search"]').value = '';
            form.querySelector('[name="status"]').value = '';

            loadSuppliers(clearLink.href);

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
            ) return;

            const url = new URL(link.href, window.location.origin);

            if (url.origin !== window.location.origin) return;

            event.preventDefault();

            loadSuppliers(url);

        });

        // Browser Back and Forward.
        window.addEventListener('popstate', () => {
            loadSuppliers(window.location.href, false);
        });

    });
</script>
