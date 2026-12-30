@extends('layouts.app')

@section('content')
    @php
        $asset = $scheduleReplacement->vehicle ?? $scheduleReplacement->crane;

        $assetType = $scheduleReplacement->asset_type ?? ($scheduleReplacement->crane_id ? 'crane' : 'vehicle');

        $assetName = $asset?->name ?? ($asset?->vehicle_name ?? ($asset?->crane_name ?? 'Unknown Asset'));

        $assetCode = $asset?->vehicle_code ?? ($asset?->crane_code ?? '—');

        $isAdmin = auth()->user()?->role?->value === 'admin';

        $canPostInventory =
            $isAdmin && $scheduleReplacement->status === 'approved' && !$scheduleReplacement->inventory_posted_at;
    @endphp

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-semibold text-gray-900">
                        Schedule Replacement
                    </h1>

                    <span
                        class="rounded-full px-2.5 py-1 text-xs font-medium
                        {{ match ($scheduleReplacement->status) {
                            'approved' => 'bg-green-100 text-green-700',
                            'submitted' => 'bg-blue-100 text-blue-700',
                            'returned' => 'bg-amber-100 text-amber-700',
                            default => 'bg-gray-100 text-gray-700',
                        } }}">
                        {{ ucfirst($scheduleReplacement->status) }}
                    </span>
                </div>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $scheduleReplacement->schedule_replacement_no ?? 'SR-' . $scheduleReplacement->id }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('schedule-replacements.index') }}"
                    class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Back
                </a>

                @if ($scheduleReplacement->isEditable())
                    <a href="{{ route('schedule-replacements.edit', $scheduleReplacement) }}"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                        Edit
                    </a>
                @endif
            </div>
        </div>

        {{-- General Information --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="mb-5 text-base font-semibold text-gray-900">
                General Information
            </h2>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-xs font-medium text-gray-500">Asset</p>
                    <p class="mt-1 text-sm font-medium text-gray-900">
                        {{ $assetName }}
                    </p>
                    <p class="mt-0.5 text-xs text-gray-500">
                        {{ ucfirst($assetType) }} · {{ $assetCode }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-gray-500">Performed By</p>
                    <p class="mt-1 text-sm font-medium text-gray-900">
                        {{ $scheduleReplacement->performedBy?->name ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-gray-500">Performed At</p>
                    <p class="mt-1 text-sm font-medium text-gray-900">
                        {{ $scheduleReplacement->performed_at?->format('d M Y, h:i A') ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-gray-500">Created At</p>
                    <p class="mt-1 text-sm font-medium text-gray-900">
                        {{ $scheduleReplacement->created_at?->format('d M Y, h:i A') ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-gray-500">Reviewed By</p>
                    <p class="mt-1 text-sm font-medium text-gray-900">
                        {{ $scheduleReplacement->reviewedBy?->name ?? 'Not reviewed' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-gray-500">Reviewed At</p>
                    <p class="mt-1 text-sm font-medium text-gray-900">
                        {{ $scheduleReplacement->reviewed_at?->format('d M Y, h:i A') ?? '—' }}
                    </p>
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <p class="text-xs font-medium text-gray-500">General Notes</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-gray-800">
                        {{ $scheduleReplacement->general_notes ?: 'No general notes.' }}
                    </p>
                </div>

                @if ($scheduleReplacement->review_notes)
                    <div class="sm:col-span-2 lg:col-span-3">
                        <p class="text-xs font-medium text-gray-500">Review Notes</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-gray-800">
                            {{ $scheduleReplacement->review_notes }}
                        </p>
                    </div>
                @endif
            </div>
        </section>

        {{-- Checklist --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="mb-5">
                <h2 class="text-base font-semibold text-gray-900">
                    Replacement Checklist
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Recorded replacement items and parts used.
                </p>
            </div>

            <div class="space-y-4">
                @forelse ($scheduleReplacement->results as $result)
                    <div class="rounded-lg border border-gray-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900">
                                    {{ $result->item_name_snapshot }}
                                </h3>
                            </div>

                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-medium
                                {{ $result->is_completed ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ $result->is_completed ? 'Completed' : 'Not Completed' }}
                            </span>
                        </div>

                        <div class="mt-4">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                Parts Used
                            </p>

                            @if ($result->parts->isEmpty())
                                <p class="rounded-lg bg-gray-50 px-3 py-3 text-xs text-gray-500">
                                    No parts recorded.
                                </p>
                            @else
                                <div class="overflow-x-auto rounded-lg border border-gray-200">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Part</th>
                                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Source
                                                </th>
                                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Warehouse
                                                </th>
                                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-500">Quantity
                                                </th>
                                            </tr>
                                        </thead>

                                        <tbody class="divide-y divide-gray-100 bg-white">
                                            @foreach ($result->parts as $part)
                                                <tr>
                                                    <td class="px-3 py-3">
                                                        <p class="text-sm font-medium text-gray-900">
                                                            {{ $part->part_name_snapshot ?? '—' }}
                                                        </p>
                                                        <p class="mt-0.5 text-xs text-gray-500">
                                                            {{ $part->part_code_snapshot ?? '—' }}
                                                        </p>
                                                    </td>

                                                    <td class="px-3 py-3">
                                                        <span
                                                            class="rounded-full px-2 py-1 text-xs font-medium
                                                            {{ $part->is_customer_part ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700' }}">
                                                            {{ $part->is_customer_part ? 'Customer' : 'Company' }}
                                                        </span>
                                                    </td>

                                                    <td class="px-3 py-3 text-sm text-gray-700">
                                                        @if ($part->is_customer_part)
                                                            —
                                                        @else
                                                            {{ $part->warehouse_name_snapshot ?? '—' }}
                                                            <p class="text-xs text-gray-500">
                                                                {{ $part->warehouse_code_snapshot ?? '' }}
                                                            </p>
                                                        @endif
                                                    </td>

                                                    <td
                                                        class="whitespace-nowrap px-3 py-3 text-right text-sm font-medium tabular-nums text-gray-900">
                                                        {{ number_format((float) $part->quantity, 3) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                        @if ($result->other)
                            <div class="mt-4 border-t border-gray-100 pt-3">
                                <p class="text-xs font-medium text-gray-500">
                                    Other Remarks
                                </p>
                                <p class="mt-1 whitespace-pre-line text-sm text-gray-800">
                                    {{ $result->other }}
                                </p>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-gray-500">
                        No checklist results found.
                    </p>
                @endforelse
            </div>
        </section>

        {{-- Workflow --}}
        @include('schedule-replacements.partials.review-actions')

        {{-- Inventory Posting --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">
                        Inventory Posting
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Company-owned parts are deducted from warehouse stock after approval.
                        Customer-owned parts are excluded.
                    </p>
                </div>

                @if ($scheduleReplacement->inventory_posted_at)
                    <span
                        class="inline-flex shrink-0 rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-700">
                        Inventory Posted
                    </span>
                @elseif ($scheduleReplacement->status === 'approved')
                    <span
                        class="inline-flex shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-700">
                        Awaiting Posting
                    </span>
                @else
                    <span
                        class="inline-flex shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                        Not Available
                    </span>
                @endif
            </div>

            @if ($scheduleReplacement->inventory_posted_at)
                <p class="mt-4 text-sm text-gray-700">
                    Posted at:
                    <span class="font-medium">
                        {{ $scheduleReplacement->inventory_posted_at->format('d M Y, h:i A') }}
                    </span>
                </p>
            @elseif ($canPostInventory)
                <form action="{{ route('schedule-replacements.post-inventory', $scheduleReplacement) }}" method="POST"
                    class="mt-4"
                    onsubmit="return confirm('Post company parts to inventory transactions? This action may deduct warehouse stock.')">
                    @csrf

                    <button type="submit"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                        Post Inventory
                    </button>
                </form>
            @endif

            @if ($scheduleReplacement->inventoryTransactions->isNotEmpty())
                <div class="mt-5 border-t border-gray-200 pt-4">
                    <h3 class="mb-3 text-sm font-semibold text-gray-800">
                        Related Inventory Transactions
                    </h3>

                    <div class="space-y-2">
                        @foreach ($scheduleReplacement->inventoryTransactions as $transaction)
                            <a href="{{ route('inventory.transactions.show', $transaction) }}"
                                class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 px-3 py-3 hover:bg-gray-50">
                                <div>
                                    <p class="text-sm font-medium text-indigo-600">
                                        {{ $transaction->transaction_no ?? 'Transaction #' . $transaction->id }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-gray-500">
                                        {{ ucfirst($transaction->type ?? 'Inventory') }}
                                        ·
                                        {{ ucfirst($transaction->status ?? '—') }}
                                    </p>
                                </div>

                                <span class="text-xs font-medium text-gray-500">
                                    View Transaction
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

    </div>
@endsection
