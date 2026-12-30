@extends('layouts.app')

@section('title', 'Transaction Details')

@section('content')
    @php
        $isReversal = $transaction->reversal_of_id !== null;
        $isReversed = $transaction->reversedBy !== null;

        $statusClasses = match ($transaction->status) {
            'posted' => 'bg-green-50 text-green-700',
            'cancelled' => 'bg-red-50 text-red-700',
            default => 'bg-amber-50 text-amber-700',
        };

        $transactionCost = $transaction->items->sum(fn($item) => (float) ($item->total_cost ?? 0));
    @endphp

    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('inventory.transactions.index') }}" class="text-sm text-gray-500 hover:text-gray-900">
                    &larr; Back to Transactions
                </a>

                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold text-gray-900">
                        {{ $transaction->transaction_number }}
                    </h1>

                    <span class="rounded-full px-3 py-1 text-xs font-medium {{ $statusClasses }}">
                        {{ ucfirst($transaction->status) }}
                    </span>

                    @if ($isReversal)
                        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">
                            Reversal
                        </span>
                    @endif

                    @if ($isReversed)
                        <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700">
                            Reversed
                        </span>
                    @endif
                </div>

                <p class="mt-1 text-sm text-gray-500">
                    {{ ucfirst(str_replace('_', ' ', $transaction->transaction_type)) }}
                    transaction details and inventory movements.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                @can('update', $transaction)
                    <a href="{{ route('inventory.transactions.edit', $transaction) }}"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Edit Draft
                    </a>
                @endcan

                @can('post', $transaction)
                    <form action="{{ route('inventory.transactions.post', $transaction) }}" method="POST"
                        onsubmit="return confirm('Post this transaction? This will update inventory stock and cannot be edited afterward.');">
                        @csrf

                        <button type="submit"
                            class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                            Post Transaction
                        </button>
                    </form>
                @endcan

                @can('cancel', $transaction)
                    <form action="{{ route('inventory.transactions.cancel', $transaction) }}" method="POST"
                        onsubmit="return confirm('Cancel this draft transaction?');">
                        @csrf

                        <button type="submit"
                            class="rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                            Cancel Draft
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        {{-- Flash messages --}}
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

        {{-- Reversal notices --}}
        @if ($isReversal)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <p class="text-sm font-semibold text-amber-900">
                    This is a reversal transaction.
                </p>

                <p class="mt-1 text-sm text-amber-800">
                    It reverses
                    <a class="font-semibold underline"
                        href="{{ route('inventory.transactions.show', $transaction->reversalOf) }}">
                        {{ $transaction->reversalOf?->transaction_number ?? 'the original transaction' }}
                    </a>.
                </p>

                @if ($transaction->reversal_reason)
                    <p class="mt-2 text-sm text-amber-800">
                        Reason: {{ $transaction->reversal_reason }}
                    </p>
                @endif
            </div>
        @elseif ($isReversed)
            <div class="rounded-xl border border-red-200 bg-red-50 p-4">
                <p class="text-sm font-semibold text-red-900">
                    This transaction has been reversed.
                </p>

                <p class="mt-1 text-sm text-red-800">
                    Reversal transaction:
                    <a href="{{ route('inventory.transactions.show', $transaction->reversedBy) }}"
                        class="font-semibold underline">
                        {{ $transaction->reversedBy->transaction_number }}
                    </a>
                </p>
            </div>
        @endif

        {{-- General information --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-base font-semibold text-gray-900">
                Transaction Information
            </h2>

            <dl class="mt-5 grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">

                <div>
                    <dt class="text-xs font-medium uppercase text-gray-500">Transaction Date</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $transaction->transaction_date?->format('d M Y H:i') ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase text-gray-500">Warehouse</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $transaction->warehouse?->name ?? '—' }}
                    </dd>
                </div>

                @if ($transaction->transaction_type === 'transfer')
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Destination Warehouse</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            {{ $transaction->relatedWarehouse?->name ?? '—' }}
                        </dd>
                    </div>
                @endif

                <div>
                    <dt class="text-xs font-medium uppercase text-gray-500">Reference Number</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $transaction->reference_number ?: '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase text-gray-500">Created By</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $transaction->createdBy?->name ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase text-gray-500">Posted By</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $transaction->postedBy?->name ?? '—' }}
                    </dd>
                </div>

                @if ($transaction->posted_at)
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Posted At</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            {{ $transaction->posted_at->format('d M Y H:i') }}
                        </dd>
                    </div>
                @endif

                <div>
                    <dt class="text-xs font-medium uppercase text-gray-500">Total Items</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $transaction->items->count() }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase text-gray-500">Transaction Cost</dt>
                    <dd class="mt-1 text-sm font-semibold text-gray-900">
                        {{ number_format($transactionCost, 2) }}
                    </dd>
                </div>

            </dl>

            @if ($transaction->notes)
                <div class="mt-5 border-t border-gray-100 pt-4">
                    <dt class="text-xs font-medium uppercase text-gray-500">Notes</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-gray-700">
                        {{ $transaction->notes }}
                    </dd>
                </div>
            @endif
        </div>

        {{-- Items --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-4">
                <h2 class="font-semibold text-gray-900">Transaction Items</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-5 py-3">Part</th>
                            <th class="px-5 py-3 text-right">Quantity</th>
                            <th class="px-5 py-3 text-right">Unit Cost</th>
                            <th class="px-5 py-3 text-right">Total Cost</th>
                            <th class="px-5 py-3">Details</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        @foreach ($transaction->items as $item)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-gray-900">
                                        {{ $item->part?->name ?? 'Deleted part' }}
                                    </p>

                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ $item->part?->part_code ?? '—' }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right tabular-nums">
                                    {{ number_format((float) $item->quantity, 3) }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right tabular-nums">
                                    {{ $item->unit_cost !== null ? number_format((float) $item->unit_cost, 2) : '—' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right font-medium tabular-nums">
                                    {{ $item->total_cost !== null ? number_format((float) $item->total_cost, 2) : '—' }}
                                </td>

                                <td class="px-5 py-4 text-gray-600">
                                    @if ($item->adjustment_direction)
                                        <p class="capitalize">
                                            {{ $item->adjustment_direction }}
                                        </p>
                                        <p class="mt-1 text-xs text-gray-500">
                                            {{ $item->adjustment_reason }}
                                        </p>
                                    @endif

                                    @if ($item->related_transaction_item_id)
                                        <p class="text-xs text-gray-500">
                                            Original issue item #{{ $item->related_transaction_item_id }}
                                        </p>
                                    @endif

                                    @if ($item->notes)
                                        <p class="mt-1 text-xs text-gray-500">
                                            {{ $item->notes }}
                                        </p>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="3" class="px-5 py-3 text-right font-semibold text-gray-700">
                                Total
                            </td>
                            <td class="px-5 py-3 text-right font-bold text-gray-900 tabular-nums">
                                {{ number_format($transactionCost, 2) }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- FIFO history --}}
        @if ($transaction->status === 'posted')
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">
                        FIFO Inventory History
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        The stock layers created, consumed, or restored by this transaction.
                    </p>
                </div>

                @foreach ($transaction->items as $item)
                    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

                        <div class="border-b border-gray-100 px-5 py-4">
                            <h3 class="font-semibold text-gray-900">
                                {{ $item->part?->name ?? 'Deleted part' }}
                                <span class="ml-1 text-sm font-normal text-gray-500">
                                    ({{ $item->part?->part_code ?? '—' }})
                                </span>
                            </h3>

                            <p class="mt-1 text-xs text-gray-500">
                                Transaction quantity: {{ number_format((float) $item->quantity, 3) }}
                            </p>
                        </div>

                        <div class="space-y-5 p-5">

                            {{-- Layers created --}}
                            @if ($item->fifoLayers->isNotEmpty())
                                <div>
                                    <h4 class="mb-3 text-sm font-semibold text-gray-800">
                                        FIFO Layers Created
                                    </h4>

                                    <div class="overflow-x-auto">
                                        <table class="min-w-full text-sm">
                                            <thead class="text-left text-xs uppercase text-gray-500">
                                                <tr>
                                                    <th class="py-2 pr-4">Layer ID</th>
                                                    <th class="py-2 pr-4">Received At</th>
                                                    <th class="py-2 pr-4 text-right">Original Qty</th>
                                                    <th class="py-2 pr-4 text-right">Remaining Qty</th>
                                                    <th class="py-2 text-right">Unit Cost</th>
                                                </tr>
                                            </thead>

                                            <tbody class="divide-y divide-gray-100">
                                                @foreach ($item->fifoLayers as $layer)
                                                    <tr>
                                                        <td class="py-3 pr-4 text-gray-700">#{{ $layer->id }}</td>
                                                        <td class="py-3 pr-4 text-gray-700">
                                                            {{ $layer->received_at?->format('d M Y H:i') ?? '—' }}
                                                        </td>
                                                        <td class="py-3 pr-4 text-right tabular-nums">
                                                            {{ number_format((float) $layer->original_quantity, 3) }}
                                                        </td>
                                                        <td class="py-3 pr-4 text-right tabular-nums">
                                                            {{ number_format((float) $layer->remaining_quantity, 3) }}
                                                        </td>
                                                        <td class="py-3 text-right tabular-nums">
                                                            {{ number_format((float) $layer->unit_cost, 2) }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif

                            {{-- Layers consumed --}}
                            @if ($item->fifoAllocations->isNotEmpty())
                                <div>
                                    <h4 class="mb-3 text-sm font-semibold text-gray-800">
                                        FIFO Layers Consumed
                                    </h4>

                                    <div class="overflow-x-auto">
                                        <table class="min-w-full text-sm">
                                            <thead class="text-left text-xs uppercase text-gray-500">
                                                <tr>
                                                    <th class="py-2 pr-4">Source Layer</th>
                                                    <th class="py-2 pr-4">Received At</th>
                                                    <th class="py-2 pr-4 text-right">Quantity</th>
                                                    <th class="py-2 pr-4 text-right">Unit Cost</th>
                                                    <th class="py-2 text-right">Total Cost</th>
                                                </tr>
                                            </thead>

                                            <tbody class="divide-y divide-gray-100">
                                                @foreach ($item->fifoAllocations as $allocation)
                                                    <tr>
                                                        <td class="py-3 pr-4 text-gray-700">
                                                            #{{ $allocation->inventory_fifo_layer_id }}
                                                        </td>
                                                        <td class="py-3 pr-4 text-gray-700">
                                                            {{ $allocation->fifoLayer?->received_at?->format('d M Y H:i') ?? '—' }}
                                                        </td>
                                                        <td class="py-3 pr-4 text-right tabular-nums">
                                                            {{ number_format((float) $allocation->quantity, 3) }}
                                                        </td>
                                                        <td class="py-3 pr-4 text-right tabular-nums">
                                                            {{ number_format((float) $allocation->unit_cost, 2) }}
                                                        </td>
                                                        <td class="py-3 text-right tabular-nums">
                                                            {{ number_format((float) $allocation->total_cost, 2) }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif

                            {{-- Return allocations --}}
                            @if ($item->returnAllocations->isNotEmpty())
                                <div>
                                    <h4 class="mb-3 text-sm font-semibold text-gray-800">
                                        Original FIFO Allocations Returned
                                    </h4>

                                    <div class="overflow-x-auto">
                                        <table class="min-w-full text-sm">
                                            <thead class="text-left text-xs uppercase text-gray-500">
                                                <tr>
                                                    <th class="py-2 pr-4">Original Layer</th>
                                                    <th class="py-2 pr-4 text-right">Returned Qty</th>
                                                    <th class="py-2 pr-4 text-right">Unit Cost</th>
                                                    <th class="py-2 text-right">Total Cost</th>
                                                </tr>
                                            </thead>

                                            <tbody class="divide-y divide-gray-100">
                                                @foreach ($item->returnAllocations as $returnAllocation)
                                                    <tr>
                                                        <td class="py-3 pr-4 text-gray-700">
                                                            #{{ $returnAllocation->originalFifoAllocation?->inventory_fifo_layer_id ?? '—' }}
                                                        </td>
                                                        <td class="py-3 pr-4 text-right tabular-nums">
                                                            {{ number_format((float) $returnAllocation->quantity, 3) }}
                                                        </td>
                                                        <td class="py-3 pr-4 text-right tabular-nums">
                                                            {{ number_format((float) $returnAllocation->unit_cost, 2) }}
                                                        </td>
                                                        <td class="py-3 text-right tabular-nums">
                                                            {{ number_format((float) $returnAllocation->total_cost, 2) }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif

                            @if ($item->fifoLayers->isEmpty() && $item->fifoAllocations->isEmpty() && $item->returnAllocations->isEmpty())
                                <p class="text-sm text-gray-500">
                                    No FIFO detail is available for this item.
                                </p>
                            @endif

                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Reversal action --}}
        @can('reverse', $transaction)
            <div class="rounded-xl border border-red-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="font-semibold text-gray-900">
                    Reverse Transaction
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Reversing creates a separate posted transaction to correct the inventory effects.
                    The original transaction will remain in the history.
                </p>

                <form action="{{ route('inventory.transactions.reverse', $transaction) }}" method="POST"
                    class="mt-4 space-y-3"
                    onsubmit="return confirm('Are you sure you want to reverse this transaction? This action cannot be undone.');">
                    @csrf

                    <div>
                        <label for="reversal_reason" class="mb-1.5 block text-sm font-medium text-gray-700">
                            Reversal Reason <span class="text-red-500">*</span>
                        </label>

                        <textarea id="reversal_reason" name="reason" rows="3" maxlength="255" required
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none"
                            placeholder="Explain why this transaction needs to be reversed..."></textarea>

                        @error('reason')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
                        Reverse Transaction
                    </button>
                </form>
            </div>
        @endcan

    </div>
@endsection
