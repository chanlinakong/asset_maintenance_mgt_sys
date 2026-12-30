@extends('layouts.app')

@section('title', 'Inventory Transactions')

@section('content')
    <div class="space-y-6">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    Inventory Transactions
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Manage stock receipts, issues, returns, transfers, and adjustments.
                </p>
            </div>

            @can('create', App\Models\InventoryTransaction::class)
                <a href="{{ route('inventory.transactions.create') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                    + New Transaction
                </a>
            @endcan
        </div>

        @if (session('success'))
            <div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                <p class="font-semibold">Please check the following:</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            <div class="p-4 sm:p-6">
                <form method="GET" action="{{ route('inventory.transactions.index') }}" id="transactions-filter-form">

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">

                        <input type="search" name="search" value="{{ $search }}"
                            placeholder="Search transaction number or reference..."
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-gray-500 focus:outline-none">

                        <select name="type" class="rounded-lg border border-gray-300 px-4 py-2 text-sm">
                            <option value="">All transaction types</option>
                            <option value="receipt" @selected($type === 'receipt')>Receipt</option>
                            <option value="issue" @selected($type === 'issue')>Issue</option>
                            <option value="return" @selected($type === 'return')>Return</option>
                            <option value="transfer" @selected($type === 'transfer')>Transfer</option>
                            <option value="adjustment" @selected($type === 'adjustment')>Adjustment</option>
                        </select>

                        <select name="status" class="rounded-lg border border-gray-300 px-4 py-2 text-sm">
                            <option value="">All statuses</option>
                            <option value="draft" @selected($status === 'draft')>Draft</option>
                            <option value="posted" @selected($status === 'posted')>Posted</option>
                            <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
                        </select>

                        <div class="flex gap-2">
                            <button type="submit"
                                class="flex-1 rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                                Search
                            </button>

                            <a id="transactions-clear-link" href="{{ route('inventory.transactions.index') }}"
                                class="{{ $search || $type || $status ? '' : 'hidden' }} rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                Clear
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <div id="transactions-results" class="overflow-x-auto">
                @include('inventory.transactions.partials.table')
            </div>
        </div>
    </div>
@endsection


<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('transactions-filter-form');
        const results = document.getElementById('transactions-results');
        const clearLink = document.getElementById('transactions-clear-link');

        if (!form || !results) return;

        async function loadTransactions(url, updateHistory = true) {
            const targetUrl = new URL(url, window.location.origin);

            results.classList.add('opacity-50', 'pointer-events-none');

            try {
                const response = await fetch(targetUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    },
                });

                if (!response.ok) {
                    throw new Error('Unable to load transactions.');
                }

                results.innerHTML = await response.text();

                for (const name of ['search', 'type', 'status']) {
                    const field = form.querySelector(`[name="${name}"]`);
                    if (field) {
                        field.value = targetUrl.searchParams.get(name) || '';
                    }
                }

                const hasFilters = ['search', 'type', 'status'].some(name =>
                    (targetUrl.searchParams.get(name) || '').trim() !== ''
                );

                clearLink?.classList.toggle('hidden', !hasFilters);

                if (updateHistory) {
                    window.history.pushState({}, '', targetUrl);
                }
            } catch (error) {
                console.error(error);
                window.location.href = targetUrl.href;
            } finally {
                results.classList.remove('opacity-50', 'pointer-events-none');
            }
        }

        form.addEventListener('submit', event => {
            event.preventDefault();

            const url = new URL(form.action, window.location.origin);
            url.search = new URLSearchParams(new FormData(form)).toString();

            loadTransactions(url);
        });

        clearLink?.addEventListener('click', event => {
            event.preventDefault();
            loadTransactions(clearLink.href);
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
            ) {
                return;
            }

            const url = new URL(link.href, window.location.origin);

            if (url.origin !== window.location.origin) return;

            event.preventDefault();
            loadTransactions(url);
        });

        window.addEventListener('popstate', () => {
            loadTransactions(window.location.href, false);
        });
    });
</script>
