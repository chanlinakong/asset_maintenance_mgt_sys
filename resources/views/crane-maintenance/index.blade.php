@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        {{-- PAGE HEADER --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Crane Maintenance
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Track crane repairs, maintenance visits, spare parts, and costs.
                </p>
            </div>

            <a href="{{ route('crane-maintenance.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg
                       bg-gray-900 px-4 py-2.5 text-sm font-medium text-white
                       transition hover:bg-gray-700">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5" />
                </svg>

                Create Maintenance
            </a>
        </div>

        {{-- FILTERS --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <form id="crane-maintenance-filter-form" method="GET" action="{{ route('crane-maintenance.index') }}"
                class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="search" class="sr-only">Search</label>

                    <input type="search" name="search" id="search" value="{{ request('search') }}"
                        placeholder="Search crane or maintenance..."
                        class="block w-full rounded-lg border-gray-300 text-sm
                               focus:border-gray-500 focus:ring-gray-500">
                </div>

                <div>
                    <label for="crane_id" class="sr-only">Crane</label>

                    <select name="crane_id" id="crane_id"
                        class="block w-full rounded-lg border-gray-300 text-sm
                               focus:border-gray-500 focus:ring-gray-500">
                        <option value="">All Cranes</option>

                        @foreach ($cranes as $crane)
                            <option value="{{ $crane->id }}" @selected((string) request('crane_id') === (string) $crane->id)>
                                {{ $crane->crane_code }} - {{ $crane->crane_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="type" class="sr-only">Maintenance Type</label>

                    <select name="type" id="type"
                        class="block w-full rounded-lg border-gray-300 text-sm
                               focus:border-gray-500 focus:ring-gray-500">
                        <option value="">All Types</option>

                        @foreach (\App\Enums\MaintenanceType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(request('type') === $type->value)>
                                {{ str($type->value)->replace('_', ' ')->title() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="sr-only">Status</label>

                    <select name="status" id="status"
                        class="block w-full rounded-lg border-gray-300 text-sm
                               focus:border-gray-500 focus:ring-gray-500">
                        <option value="">All Statuses</option>

                        @foreach (\App\Enums\MaintenanceStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                                {{ str($status->value)->replace('_', ' ')->title() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4">
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg
                               bg-gray-900 px-4 py-2 text-sm font-medium text-white
                               transition hover:bg-gray-700">
                        Filter
                    </button>

                    <a href="{{ route('crane-maintenance.index') }}" id="crane-maintenance-reset"
                        class="inline-flex items-center justify-center rounded-lg
                               border border-gray-300 px-4 py-2 text-sm font-medium
                               text-gray-700 transition hover:bg-gray-50">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- TABLE --}}
        <div id="crane-maintenance-table" aria-live="polite" aria-busy="false">
            @include('crane-maintenance.partials.table')
        </div>

    </div>

    {{-- AJAX FILTERING AND PAGINATION --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('crane-maintenance-filter-form');
            const tableContainer = document.getElementById('crane-maintenance-table');
            const resetLink = document.getElementById('crane-maintenance-reset');

            if (!form || !tableContainer) {
                return;
            }

            let activeController = null;

            async function loadTable(url, updateHistory = true) {
                if (activeController) {
                    activeController.abort();
                }

                activeController = new AbortController();

                tableContainer.setAttribute('aria-busy', 'true');
                tableContainer.classList.add('opacity-50', 'pointer-events-none');

                try {
                    const response = await fetch(url, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'text/html',
                        },
                        signal: activeController.signal,
                    });

                    if (!response.ok) {
                        throw new Error('Unable to load crane maintenance records.');
                    }

                    const html = await response.text();

                    tableContainer.innerHTML = html;

                    if (updateHistory) {
                        window.history.pushState({}, '', url);
                    }

                } catch (error) {
                    if (error.name !== 'AbortError') {
                        console.error(error);
                        window.location.href = url;
                    }
                } finally {
                    tableContainer.setAttribute('aria-busy', 'false');
                    tableContainer.classList.remove('opacity-50', 'pointer-events-none');
                }
            }

            form.addEventListener('submit', (event) => {
                event.preventDefault();

                const url = new URL(form.action, window.location.origin);
                const formData = new FormData(form);

                for (const [key, value] of formData.entries()) {
                    if (String(value).trim() !== '') {
                        url.searchParams.set(key, value);
                    }
                }

                url.searchParams.delete('page');

                loadTable(url.toString());
            });

            // Handle pagination links rendered inside the table partial.
            // Handle pagination links only; let View/Edit navigate normally.
            tableContainer.addEventListener('click', (event) => {
                const link = event.target.closest('a');

                if (!link || !tableContainer.contains(link)) return;

                // Keep Ctrl/Cmd-click and "open in new tab" working
                if (event.ctrlKey || event.metaKey || event.shiftKey || link.target === '_blank') return;

                const url = new URL(link.href, window.location.origin);
                const indexPath = new URL(form.action, window.location.origin).pathname;

                // Only the index URL itself (e.g. /crane-maintenance?page=2)
                if (url.origin !== window.location.origin || url.pathname !== indexPath) return;

                event.preventDefault();
                loadTable(url.toString());
            });

            resetLink?.addEventListener('click', (event) => {
                event.preventDefault();

                form.querySelectorAll('input, select').forEach((field) => {
                    field.value = '';
                });

                loadTable(resetLink.href);
            });

            // Restore the previous filter/page when using browser Back or Forward.
            window.addEventListener('popstate', () => {
                const url = new URL(window.location.href);

                form.querySelectorAll('[name]').forEach((field) => {
                    field.value = url.searchParams.get(field.name) ?? '';
                });

                loadTable(url.toString(), false);
            });
        });
    </script>
@endsection
