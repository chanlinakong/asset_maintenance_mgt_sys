@if ($transactions->isEmpty())
    <div class="px-6 py-12 text-center">
        <p class="text-sm font-medium text-gray-900">No transactions found</p>
        <p class="mt-1 text-sm text-gray-500">
            Try changing your search or filters.
        </p>
    </div>
@else
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
            <tr>
                <th class="px-6 py-3">Transaction</th>
                <th class="px-6 py-3">Type</th>
                <th class="px-6 py-3">Warehouse</th>
                <th class="px-6 py-3">Date</th>
                <th class="px-6 py-3">Status</th>
                <th class="px-6 py-3 text-right">Action</th>
            </tr>
        </thead>

        <tbody class="divide-y divide-gray-100 bg-white">
            @foreach ($transactions as $transaction)
                <tr class="hover:bg-gray-50">
                    <td class="whitespace-nowrap px-6 py-4">
                        <a href="{{ route('inventory.transactions.show', $transaction) }}"
                            class="font-semibold text-gray-900 hover:text-blue-700">
                            {{ $transaction->transaction_number }}
                        </a>

                        @if ($transaction->reversal_of_id)
                            <p class="mt-1 text-xs text-amber-700">
                                Reversal of {{ $transaction->reversalOf?->transaction_number ?? 'transaction' }}
                            </p>
                        @elseif ($transaction->reversedBy)
                            <p class="mt-1 text-xs text-red-600">
                                Reversed
                            </p>
                        @endif

                        @if ($transaction->reference_number)
                            <p class="mt-1 text-xs text-gray-500">
                                Ref: {{ $transaction->reference_number }}
                            </p>
                        @endif
                    </td>

                    <td class="whitespace-nowrap px-6 py-4 capitalize text-gray-700">
                        {{ str_replace('_', ' ', $transaction->transaction_type) }}
                    </td>

                    <td class="px-6 py-4 text-gray-700">
                        <p>{{ $transaction->warehouse?->name ?? '—' }}</p>

                        @if ($transaction->transaction_type === 'transfer')
                            <p class="mt-1 text-xs text-gray-500">
                                To: {{ $transaction->relatedWarehouse?->name ?? '—' }}
                            </p>
                        @endif
                    </td>

                    <td class="whitespace-nowrap px-6 py-4 text-gray-600">
                        {{ $transaction->transaction_date?->format('d M Y H:i') ?? '—' }}
                    </td>

                    <td class="whitespace-nowrap px-6 py-4">
                        @php
                            $statusClasses = match ($transaction->status) {
                                'posted' => 'bg-green-50 text-green-700',
                                'cancelled' => 'bg-red-50 text-red-700',
                                default => 'bg-amber-50 text-amber-700',
                            };
                        @endphp

                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $statusClasses }}">
                            {{ ucfirst($transaction->status) }}
                        </span>
                    </td>

                    <td class="whitespace-nowrap px-6 py-4 text-right">
                        <a href="{{ route('inventory.transactions.show', $transaction) }}"
                            class="font-medium text-gray-700 hover:text-blue-700">
                            View
                        </a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @include('vendors.pagination.custom', ['paginator' => $transactions])
@endif
