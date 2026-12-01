@extends('layouts.app')

@section('title', 'Spare Parts')

@section('content')

    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h1 class="text-2xl font-bold">
                    Spare Parts
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Manage the spare parts available for maintenance work.
                </p>
            </div>

            <a href="{{ route('parts.create') }}"
                class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                + Add Spare Part
            </a>

        </div>

        {{-- Flash Messages --}}
        @if(session('success'))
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

                <form method="GET"
                    action="{{ route('parts.index') }}"
                    id="parts-filter-form">

                    <div class="flex flex-col justify-end gap-3 sm:flex-row sm:items-center">

                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Search by code, name, category..."
                            class="w-full rounded-lg border border-gray-300 px-4 py-2
                                   focus:border-gray-500 focus:outline-none
                                   sm:max-w-md">

                        <select name="status"
                            class="rounded-lg border border-gray-300 px-4 py-2">

                            <option value="">All Statuses</option>

                            <option value="active" @selected($status === 'active')>
                                Active
                            </option>

                            <option value="inactive" @selected($status === 'inactive')>
                                Inactive
                            </option>

                        </select>

                        <button type="submit"
                            class="rounded-lg bg-gray-900 px-5 py-2 text-white hover:bg-gray-800">
                            Search
                        </button>

                        <a id="parts-clear-link"
                            href="{{ route('parts.index') }}"
                            class="{{ $search || $status ? '' : 'hidden' }}
                                   rounded-lg border border-gray-300 px-5 py-2
                                   text-center hover:bg-gray-50">
                            Clear
                        </a>

                    </div>

                </form>

            </div>

            {{-- AJAX Table Results --}}
            <div class="overflow-x-auto" id="parts-results">

                @include('parts.partials.table')

            </div>

        </div>

    </div>

@endsection

<script>
    document.addEventListener('DOMContentLoaded', () => {

        const form = document.getElementById('parts-filter-form');
        const results = document.getElementById('parts-results');
        const clearLink = document.getElementById('parts-clear-link');

        if (!form || !results) return;

        async function loadParts(url, updateHistory = true) {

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
                    throw new Error('Unable to load spare parts.');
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

                // Synchronize filters with URL.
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

            loadParts(url);

        });

        // Clear filters.
        clearLink?.addEventListener('click', event => {

            event.preventDefault();

            form.querySelector('[name="search"]').value = '';
            form.querySelector('[name="status"]').value = '';

            loadParts(clearLink.href);

        });

        // AJAX pagination only.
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

            loadParts(url);

        });

        // Browser Back and Forward.
        window.addEventListener('popstate', () => {

            loadParts(window.location.href, false);

        });

    });
</script>
