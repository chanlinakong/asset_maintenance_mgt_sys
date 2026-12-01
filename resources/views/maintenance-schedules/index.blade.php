@extends('layouts.app')

@section('title', 'Maintenance Schedules')

@section('content')

    <div class="space-y-6">

        {{-- Page Heading --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    Maintenance Schedules
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Manage preventive maintenance schedules.
                </p>
            </div>

            @can('create', App\Models\MaintenanceSchedule::class)
                <a href="{{ route('maintenance-schedules.create') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-gray-800">
                    <span class="mr-2 text-lg">+</span>
                    New Schedule
                </a>
            @endcan

        </div>

        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Search and Table --}}
        <div class="overflow-hidden rounded-xl bg-white shadow-sm">

            {{-- Search and Filters --}}
            <div class="border-b border-gray-100 p-4 sm:p-6">

                <form method="GET"
                    action="{{ route('maintenance-schedules.index') }}"
                    id="maintenance-schedule-form">

                    <div class="flex flex-col justify-end gap-3 sm:flex-row sm:items-center">

                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Search schedule or vehicle..."
                            class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-gray-500 focus:outline-none sm:max-w-md">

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

                        <select name="due_status"
                            class="rounded-lg border border-gray-300 px-4 py-2">
                            <option value="">All Due Status</option>

                            <option value="up_to_date" @selected(request('due_status') === 'up_to_date')>
                                Up to Date
                            </option>

                            <option value="due_soon" @selected(request('due_status') === 'due_soon')>
                                Due Soon
                            </option>

                            <option value="overdue" @selected(request('due_status') === 'overdue')>
                                Overdue
                            </option>
                        </select>

                        <button type="submit"
                            class="rounded-lg bg-gray-900 px-5 py-2 text-sm font-medium text-white transition hover:bg-gray-800">
                            Search
                        </button>

                        <a id="schedule-clear-link"
                            href="{{ route('maintenance-schedules.index') }}"
                            class="{{ $search || $status || request('due_status') ? '' : 'hidden' }} rounded-lg border border-gray-300 px-5 py-2 text-center text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                            Clear
                        </a>

                    </div>
                </form>
            </div>

            {{-- AJAX Results --}}
            <div id="maintenance-schedule-data-table">
                @include('maintenance-schedules.partials.table')
            </div>

        </div>

    </div>

@endsection

<script>
document.addEventListener('DOMContentLoaded', () => {

    const form = document.getElementById('maintenance-schedule-form');
    const table = document.getElementById('maintenance-schedule-data-table');
    const clearLink = document.getElementById('schedule-clear-link');

    if (!form || !table) return;

    const filterNames = ['search', 'status', 'due_status'];

    async function refreshSchedules(url, updateHistory = true) {

        const targetUrl = new URL(url, window.location.origin);

        table.style.opacity = '0.5';
        table.style.pointerEvents = 'none';

        try {

            const response = await fetch(targetUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                }
            });

            if (!response.ok) {
                throw new Error('Failed to load maintenance schedules.');
            }

            // Replace only the results.
            table.innerHTML = await response.text();

            const params = targetUrl.searchParams;

            // Synchronize filter fields.
            filterNames.forEach(name => {
                const field = form.elements.namedItem(name);

                if (field) {
                    field.value = params.get(name) || '';
                }
            });

            // Update Clear visibility.
            const hasFilters = filterNames.some(name =>
                (params.get(name) || '').trim() !== ''
            );

            clearLink?.classList.toggle('hidden', !hasFilters);

            // Update browser URL.
            if (updateHistory) {
                history.pushState({}, '', targetUrl);
            }

        } catch (error) {

            window.location.href = targetUrl.href;

        } finally {

            table.style.opacity = '1';
            table.style.pointerEvents = '';

        }
    }

    // Search and filter.
    form.addEventListener('submit', event => {

        event.preventDefault();

        const url = new URL(form.action, window.location.origin);

        url.search = new URLSearchParams(
            new FormData(form)
        ).toString();

        refreshSchedules(url);

    });

    // Clear all filters.
    clearLink?.addEventListener('click', event => {

        event.preventDefault();

        form.reset();

        refreshSchedules(clearLink.href);

    });

    // AJAX pagination.
    table.addEventListener('click', event => {

        const link = event.target.closest('nav[role="navigation"] a');

        if (!link || !table.contains(link)) return;

        if (
            link.target === '_blank' ||
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }

        const url = new URL(link.href, window.location.origin);

        if (url.origin !== window.location.origin) return;

        event.preventDefault();

        refreshSchedules(url);

    });

    // Browser Back and Forward.
    window.addEventListener('popstate', () => {
        refreshSchedules(window.location.href, false);
    });

});
</script>
