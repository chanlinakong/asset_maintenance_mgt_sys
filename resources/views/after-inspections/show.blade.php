@extends('layouts.app')

@section('content')

@if(session('success'))
    <div class="rounded-lg bg-green-50 border border-green-200 px-4 py-3
                text-sm text-green-800">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="rounded-lg bg-red-50 border border-red-200 px-4 py-3">
        <p class="text-sm font-semibold text-red-800">
            Please correct the following:
        </p>

        <ul class="list-disc list-inside text-sm text-red-700 mt-2">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-semibold text-gray-900">
                    After Inspection
                </h1>

                @php
                    $statusStyles = [
                        'draft' => 'bg-gray-100 text-gray-700',
                        'in_progress' => 'bg-blue-100 text-blue-700',
                        'submitted' => 'bg-indigo-100 text-indigo-700',
                        'returned' => 'bg-amber-100 text-amber-700',
                        'approved' => 'bg-green-100 text-green-700',
                    ];

                    $statusLabels = [
                        'draft' => 'Draft',
                        'in_progress' => 'In Progress',
                        'submitted' => 'Submitted',
                        'returned' => 'Returned',
                        'approved' => 'Approved',
                    ];
                @endphp

                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold
                    {{ $statusStyles[$afterInspection->status] ?? 'bg-gray-100 text-gray-700' }}">
                    {{ $statusLabels[$afterInspection->status] ?? ucfirst(str_replace('_', ' ', $afterInspection->status)) }}
                </span>
            </div>

            <p class="mt-1 text-sm text-gray-500">
                Record:
                <span class="font-medium text-gray-700">
                    {{ $afterInspection->after_inspection_no }}
                </span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($afterInspection->isEditable())
                <a href="{{ route('after-inspections.edit', $afterInspection) }}"
                   class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                    Edit
                </a>
            @endif

            <a href="{{ route('after-inspections.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 4v16m8-8H4"/>
                </svg>
                New After Inspection
            </a>
        </div>
    </div>

    {{-- General Information --}}
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 px-5 py-4">
            <h2 class="text-base font-semibold text-gray-900">
                General Information
            </h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Asset Type
                </p>
                <p class="mt-1 text-sm font-medium text-gray-900">
                    {{ ucfirst($afterInspection->asset_type) }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Asset
                </p>
                <p class="mt-1 text-sm font-medium text-gray-900">
                    @if($afterInspection->vehicle)
                        {{ $afterInspection->vehicle->vehicle_code }}
                        - {{ $afterInspection->vehicle->name }}
                    @elseif($afterInspection->crane)
                        {{ $afterInspection->crane->crane_code }}
                        - {{ $afterInspection->crane->crane_name }}
                        ({{ $afterInspection->crane->crane_type }})
                    @else
                        <span class="text-gray-400">Asset unavailable</span>
                    @endif
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Performed By
                </p>
                <p class="mt-1 text-sm font-medium text-gray-900">
                    {{ $afterInspection->performer?->name ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Performed At
                </p>
                <p class="mt-1 text-sm text-gray-900">
                    {{ $afterInspection->performed_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Created At
                </p>
                <p class="mt-1 text-sm text-gray-900">
                    {{ $afterInspection->created_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            @if($afterInspection->reviewer)
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                        Reviewed By
                    </p>
                    <p class="mt-1 text-sm text-gray-900">
                        {{ $afterInspection->reviewer->name }}
                    </p>
                </div>
            @endif

            @if($afterInspection->reviewed_at)
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                        Reviewed At
                    </p>
                    <p class="mt-1 text-sm text-gray-900">
                        {{ $afterInspection->reviewed_at->format('d M Y, h:i A') }}
                    </p>
                </div>
            @endif
        </div>

        @if($afterInspection->general_notes)
            <div class="border-t border-gray-100 px-5 py-4">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    General Notes
                </p>
                <p class="mt-2 whitespace-pre-line text-sm text-gray-700">
                    {{ $afterInspection->general_notes }}
                </p>
            </div>
        @endif
    </section>

    {{-- Submission and Review Actions --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 space-y-4">

        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-gray-800">
                Submission & Review
            </h2>

            <span class="text-xs text-gray-500">
                {{ ucfirst(str_replace('_', ' ', $afterInspection->status)) }}
            </span>
        </div>

        {{-- Previous Review Information --}}
        @if($afterInspection->reviewed_at)
            <div class="rounded-lg bg-gray-50 border border-gray-200 p-4 space-y-2">
                <div class="text-sm">
                    <span class="font-medium text-gray-700">Reviewed by:</span>
                    {{ $afterInspection->reviewer?->name ?? '—' }}
                </div>

                <div class="text-sm">
                    <span class="font-medium text-gray-700">Reviewed at:</span>
                    {{ $afterInspection->reviewed_at->format('d M Y, h:i A') }}
                </div>

                @if($afterInspection->review_notes)
                    <div class="text-sm">
                        <span class="font-medium text-gray-700">Review notes:</span>
                        <p class="mt-1 text-gray-600 whitespace-pre-line">
                            {{ $afterInspection->review_notes }}
                        </p>
                    </div>
                @endif
            </div>
        @endif

        {{-- Submit Action --}}
        @if(
            $afterInspection->isEditable()
            && (
                $afterInspection->performed_by === auth()->id()
                || auth()->user()->role?->value === 'admin'
            )
        )
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-gray-800">
                        Ready for review?
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        Submit this record to an administrator for review.
                    </p>
                </div>

                <form method="POST"
                    action="{{ route('after-inspections.submit', $afterInspection) }}"
                    onsubmit="return confirm('Submit this After Inspection for review? You will no longer be able to edit it unless it is returned.');">
                    @csrf

                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2
                                rounded-lg bg-indigo-600 text-white text-sm font-medium
                                hover:bg-indigo-700">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="m5 12 4 4L19 6"/>
                        </svg>
                        Submit for Review
                    </button>
                </form>
            </div>
        @endif

        {{-- Admin Review Actions --}}
        @if(
            auth()->user()->role?->value === 'admin'
            && $afterInspection->status === \App\Models\AfterInspection::STATUS_SUBMITTED
        )
            <div class="border-t border-gray-200 pt-4 space-y-4">

                <div>
                    <h3 class="text-sm font-semibold text-gray-800">
                        Administrator Review
                    </h3>
                    <p class="text-xs text-gray-500 mt-1">
                        Approve this record or return it with a correction reason.
                    </p>
                </div>

                {{-- Approve --}}
                <form method="POST"
                    action="{{ route('after-inspections.review', $afterInspection) }}"
                    onsubmit="return confirm('Approve this After Inspection?');">
                    @csrf

                    <input type="hidden" name="decision" value="approve">

                    <button type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2
                                rounded-lg bg-green-600 text-white text-sm
                                font-medium hover:bg-green-700">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="m5 12 4 4L19 6"/>
                        </svg>
                        Approve
                    </button>
                </form>

                {{-- Return --}}
                <form method="POST"
                    action="{{ route('after-inspections.review', $afterInspection) }}"
                    class="space-y-3"
                    onsubmit="return confirm('Return this After Inspection for correction?');">
                    @csrf

                    <input type="hidden" name="decision" value="return">

                    <div>
                        <label for="review_notes"
                            class="block text-sm font-medium text-gray-700 mb-1">
                            Reason for Returning
                            <span class="text-red-500">*</span>
                        </label>

                        <textarea name="review_notes"
                                id="review_notes"
                                rows="3"
                                required
                                maxlength="2000"
                                placeholder="Explain what needs to be corrected..."
                                class="w-full rounded-lg border-gray-300 text-sm
                                        focus:border-indigo-500 focus:ring-indigo-500">{{ old('review_notes') }}</textarea>

                        @error('review_notes')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2
                                rounded-lg bg-orange-600 text-white text-sm
                                font-medium hover:bg-orange-700">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 7h16M4 7l4-4m-4 4 4 4M20 17H4m16 0-4-4m4 4-4 4"/>
                        </svg>
                        Return for Correction
                    </button>
                </form>

            </div>
        @endif

        {{-- Approved Message --}}
        @if($afterInspection->isApproved())
            <div class="rounded-lg bg-green-50 border border-green-200 p-3">
                <p class="text-sm font-medium text-green-800">
                    This After Inspection has been approved.
                </p>
                <p class="text-xs text-green-700 mt-1">
                    It is now read-only. Inventory posting will be handled separately.
                </p>
            </div>
        @endif

        {{-- Inventory Posting --}}
        @if($afterInspection->isApproved())
            <div class="border-t border-gray-200 pt-4 space-y-3">

                <div>
                    <h3 class="text-sm font-semibold text-gray-800">
                        Inventory Posting
                    </h3>

                    @if($afterInspection->inventory_posted_at)
                        <p class="text-sm text-green-700 mt-1">
                            Inventory posted on
                            {{ $afterInspection->inventory_posted_at->format('d M Y, h:i A') }}.
                        </p>
                    @else
                        <p class="text-sm text-gray-500 mt-1">
                            Company-owned spare parts are ready to be issued from their selected warehouses.
                        </p>
                    @endif
                </div>

                @if(!$afterInspection->inventory_posted_at
                    && auth()->user()->role?->value === 'admin')

                    <form method="POST"
                        action="{{ route('after-inspections.post-inventory', $afterInspection) }}"
                        onsubmit="return confirm('Post company-owned spare parts to inventory? This will deduct stock from the selected warehouses.');">
                        @csrf

                        <button type="submit"
                                class="inline-flex items-center gap-2 px-4 py-2
                                    rounded-lg bg-indigo-600 text-white text-sm
                                    font-medium hover:bg-indigo-700">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M5 12h14m-7-7 7 7-7 7"/>
                            </svg>
                            Post Inventory
                        </button>
                    </form>

                @endif

                @if($afterInspection->inventoryTransactions->isNotEmpty())
                    <div class="space-y-2">
                        <p class="text-xs font-semibold text-gray-600">
                            Related Inventory Transactions
                        </p>

                        @foreach($afterInspection->inventoryTransactions as $transaction)
                            <a href="{{ route('inventory.transactions.show', $transaction) }}"
                            class="flex flex-col sm:flex-row sm:items-center
                                    sm:justify-between gap-1 rounded-lg border
                                    border-gray-200 px-3 py-2 hover:bg-gray-50">

                                <span class="text-sm font-medium text-indigo-600">
                                    {{ $transaction->transaction_number }}
                                </span>

                                <span class="text-xs text-gray-500">
                                    {{ ucfirst($transaction->status) }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif

            </div>
        @endif

    </div>

    {{-- Checklist --}}
    <section
    x-data="{
        attachmentModalOpen: false,
        selectedAttachments: [],
        selectedItemName: '',

        attachmentGroups: [
            { key: 'after', label: 'After' },
            { key: 'during', label: 'During' },
            { key: 'before', label: 'Before' },
            { key: 'other', label: 'Other' },
        ],

        openAttachments(attachments, itemName) {
            this.selectedAttachments = attachments;
            this.selectedItemName = itemName;
            this.attachmentModalOpen = true;
        },

        closeAttachments() {
            this.attachmentModalOpen = false;

            // Wait until the leave transition has finished.
            setTimeout(() => {
                if (!this.attachmentModalOpen) {
                    this.selectedAttachments = [];
                    this.selectedItemName = '';
                }
            }, 200);
        },

        getAttachments(type) {
            return this.selectedAttachments.filter(
                attachment => attachment.attachment_type === type
            );
        },

        formatFileSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';

            return (bytes / 1048576).toFixed(1) + ' MB';
        }
    }"
    class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
>
        <div class="flex flex-col gap-2 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-gray-900">
                    After Inspection Checklist
                </h2>
                <p class="mt-1 text-xs text-gray-500">
                    {{ $afterInspection->results->count() }} checklist items
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 text-xs text-gray-500">
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full bg-green-500"></span>
                    Completed
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full bg-gray-400"></span>
                    Not completed
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-[1050px] w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="w-12 px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            #
                        </th>
                        <th class="min-w-[190px] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Item
                        </th>
                        <th class="min-w-[230px] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Part Name / Code
                        </th>
                        <th class="w-24 px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Quantity
                        </th>
                        <th class="w-28 px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Task
                        </th>
                        <th class="w-28 px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Attachments
                        </th>
                        <th class="min-w-[200px] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Other
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($afterInspection->results as $index => $result)
                        <tr class="align-top hover:bg-gray-50/70">
                            <td class="px-4 py-3 text-sm text-gray-500">
                                {{ $index + 1 }}
                            </td>

                            <td class="px-4 py-3">
                                <p class="text-sm font-medium text-gray-900">
                                    {{ $result->item_name_snapshot }}
                                </p>
                            </td>

                            <td class="px-4 py-3">
                                @forelse($result->parts as $part)
                                    <div class="{{ !$loop->first ? 'mt-2 border-t border-gray-100 pt-2' : '' }}">
                                        <p class="text-sm font-medium text-gray-800">
                                            {{ $part->part_name_snapshot ?: 'Unnamed part' }}
                                        </p>

                                        <p class="mt-0.5 text-xs text-gray-500">
                                            {{ $part->part_code_snapshot ?: 'No code' }}
                                        </p>

                                        <div class="mt-1 flex flex-wrap items-center gap-2">
                                            @if($part->is_customer_part)
                                                <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700">
                                                    Customer Part
                                                </span>
                                            @else
                                                <span class="inline-flex rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-700">
                                                    Company Part
                                                </span>

                                                @if($part->warehouse_name_snapshot)
                                                    <span class="text-[11px] text-gray-500">
                                                        Warehouse:
                                                        {{ $part->warehouse_name_snapshot }}
                                                        @if($part->warehouse_code_snapshot)
                                                            ({{ $part->warehouse_code_snapshot }})
                                                        @endif
                                                    </span>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <span class="text-sm text-gray-400">No spare parts</span>
                                @endforelse
                            </td>

                            <td class="px-4 py-3">
                                @forelse($result->parts as $part)
                                    <p class="{{ !$loop->first ? 'mt-2 border-t border-gray-100 pt-2' : '' }} text-sm tabular-nums text-gray-700">
                                        {{ number_format((float) $part->quantity, 3, '.', '') }}
                                    </p>
                                @empty
                                    <span class="text-sm text-gray-400">—</span>
                                @endforelse
                            </td>

                            <td class="px-4 py-3 text-center">
                                @if($result->is_completed)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M5 13l4 4L19 7"/>
                                        </svg>
                                        Completed
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                                        Not completed
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-center">
    <button
        type="button"
        @click="openAttachments(
            @js(
                $result->attachments->map(fn ($attachment) => [
                    'id' => $attachment->id,
                    'file_name' => $attachment->file_name,
                    'url' => Storage::disk('public')->url($attachment->file_path),
                    'file_type' => $attachment->file_type,
                    'is_image' => str_starts_with($attachment->file_type, 'image/'),
                    'attachment_type' => $attachment->attachment_type,
                    'file_size' => $attachment->file_size,
                    'created_at' => $attachment->created_at?->format('d M Y, h:i A'),
                    'uploader' => $attachment->uploader?->name,
                ])->values()
            ),
            @js($result->item_name_snapshot)
        )"
        class="group inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-2.5 py-1.5 text-xs font-medium text-gray-600 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700"
        title="View attachments"
    >
        <svg
            class="h-4 w-4"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="1.7"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l7.07-7.071a4 4 0 00-5.656-5.657L5.757 10.757a6 6 0 108.485 8.486L20.5 13"
            />
        </svg>

        <span>
            {{ $result->attachments->count() }}
        </span>
    </button>
</td>

                            <td class="px-4 py-3">
                                @if($result->other)
                                    <p class="whitespace-pre-line text-sm text-gray-700">
                                        {{ $result->other }}
                                    </p>
                                @else
                                    <span class="text-sm text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-500">
                                No checklist results found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{-- Attachment Preview Modal --}}
<div
    x-cloak
    x-show="attachmentModalOpen"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @keydown.escape.window="closeAttachments()"
    @click.self="closeAttachments()"
    class="fixed inset-0 z-[100] flex items-center justify-center bg-gray-900/50 p-3 backdrop-blur-[2px] sm:p-6"
>
    <div
        x-show="attachmentModalOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-3 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-3 scale-95"
        @click.stop
        class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
    >

        {{-- Modal Header --}}
        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-200 px-5 py-4 sm:px-6">

            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.7"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l7.07-7.071a4 4 0 00-5.656-5.657L5.757 10.757a6 6 0 108.485 8.486L20.5 13"
                            />
                        </svg>
                    </div>

                    <div class="min-w-0">
                        <h3 class="text-base font-semibold text-gray-900">
                            Attachments
                        </h3>

                        <p
                            class="mt-0.5 truncate text-xs text-gray-500"
                            x-text="selectedItemName"
                        ></p>
                    </div>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-3">
                <span
                    class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600"
                    x-text="selectedAttachments.length + ' files'"
                ></span>

                <button
                    type="button"
                    @click="closeAttachments()"
                    class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                    aria-label="Close modal"
                >
                    <svg
                        class="h-5 w-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="1.8"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M6 18L18 6M6 6l12 12"
                        />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Scrollable Modal Content --}}
        <div class="min-h-0 flex-1 overflow-y-auto bg-gray-50/70 px-5 py-5 sm:px-6">

            {{-- Empty State --}}
            <template x-if="selectedAttachments.length === 0">
                <div class="flex flex-col items-center justify-center py-16 text-center">

                    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                        <svg
                            class="h-7 w-7"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l7.07-7.071a4 4 0 00-5.656-5.657L5.757 10.757a6 6 0 108.485 8.486L20.5 13"
                            />
                        </svg>
                    </div>

                    <p class="mt-3 text-sm font-medium text-gray-700">
                        No attachments available
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        There are no files attached to this checklist item.
                    </p>
                </div>
            </template>

            {{-- Attachment Groups --}}
            <div class="space-y-6">

                <template
                    x-for="group in attachmentGroups"
                    :key="group.key"
                >
                    <section
                        x-show="getAttachments(group.key).length > 0"
                    >

                        {{-- Group Heading --}}
                        <div class="mb-3 flex items-center justify-between border-b border-gray-200 pb-2">

                            <h4
                                class="text-sm font-semibold text-gray-800"
                                x-text="group.label"
                            ></h4>

                            <span
                                class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-500"
                                x-text="getAttachments(group.key).length + ' files'"
                            ></span>
                        </div>

                        {{-- Attachment Grid --}}
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">

                            <template
                                x-for="attachment in getAttachments(group.key)"
                                :key="attachment.id"
                            >
                                <a
                                    :href="attachment.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="group overflow-hidden rounded-xl border border-gray-200 bg-white transition hover:border-blue-300 hover:shadow-md"
                                    :title="'Open ' + attachment.file_name"
                                >

                                    {{-- Image Thumbnail --}}
                                    <template x-if="attachment.is_image">
                                        <div class="relative aspect-[4/3] overflow-hidden bg-gray-100">

                                            <img
                                                :src="attachment.url"
                                                :alt="attachment.file_name"
                                                loading="lazy"
                                                class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                            >

                                            <div class="absolute inset-0 flex items-center justify-center bg-black/0 transition group-hover:bg-black/10">
                                                <span class="flex h-9 w-9 scale-90 items-center justify-center rounded-full bg-white/90 text-gray-700 opacity-0 shadow transition group-hover:scale-100 group-hover:opacity-100">
                                                    <svg
                                                        class="h-4 w-4"
                                                        fill="none"
                                                        viewBox="0 0 24 24"
                                                        stroke="currentColor"
                                                        stroke-width="1.8"
                                                    >
                                                        <path
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                            d="M15 15l6 6m-11-4a7 7 0 110-14 7 7 0 010 14z"
                                                        />
                                                    </svg>
                                                </span>
                                            </div>

                                        </div>
                                    </template>

                                    {{-- PDF Preview Tile --}}
                                    <template x-if="!attachment.is_image">
                                        <div class="flex aspect-[4/3] flex-col items-center justify-center gap-2 bg-red-50/60 transition group-hover:bg-red-50">

                                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-red-100 text-red-600">
                                                <svg
                                                    class="h-7 w-7"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                    stroke-width="1.5"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M7 3.75h7.5L19 8.25v12A1.75 1.75 0 0117.25 22h-10.5A1.75 1.75 0 015 20.25V5.5A1.75 1.75 0 016.75 3.75H7z"
                                                    />
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M14 4v5h5M8 15h8M8 18h5"
                                                    />
                                                </svg>
                                            </div>

                                            <span class="rounded bg-red-100 px-2 py-0.5 text-[10px] font-bold tracking-wide text-red-600">
                                                PDF DOCUMENT
                                            </span>

                                        </div>
                                    </template>

                                    {{-- File Information --}}
                                    <div class="p-2.5">

                                        <p
                                            class="truncate text-xs font-medium text-gray-800"
                                            :title="attachment.file_name"
                                            x-text="attachment.file_name"
                                        ></p>

                                        <div class="mt-1.5 flex items-center justify-between gap-2">

                                            <span
                                                class="text-[10px] text-gray-400"
                                                x-text="formatFileSize(attachment.file_size)"
                                            ></span>

                                            <span class="inline-flex items-center gap-1 text-[10px] font-medium text-blue-600 opacity-0 transition group-hover:opacity-100">
                                                Open
                                                <svg
                                                    class="h-3 w-3"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                    stroke-width="1.8"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M7 17L17 7M7 7h10v10"
                                                    />
                                                </svg>
                                            </span>

                                        </div>

                                        <p
                                            x-show="attachment.uploader"
                                            class="mt-1 truncate text-[10px] text-gray-400"
                                            x-text="'Uploaded by ' + attachment.uploader"
                                        ></p>

                                    </div>

                                </a>
                            </template>

                        </div>

                    </section>
                </template>

            </div>

        </div>

        {{-- Modal Footer --}}
        <div class="flex shrink-0 items-center justify-between border-t border-gray-200 bg-white px-5 py-3 sm:px-6">

            <p class="text-xs text-gray-500">
                Click a file to open it.
            </p>

            <button
                type="button"
                @click="closeAttachments()"
                class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-medium text-gray-700 transition hover:bg-gray-50"
            >
                Close
            </button>

        </div>

    </div>
</div>
    </section>

    {{-- Inventory Posting Information --}}
    @if($afterInspection->inventory_posted_at)
        <div class="rounded-xl border border-green-200 bg-green-50 px-5 py-4">
            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M5 13l4 4L19 7"/>
                </svg>

                <div>
                    <p class="text-sm font-semibold text-green-800">
                        Inventory posted
                    </p>
                    <p class="mt-1 text-sm text-green-700">
                        Company spare-part inventory was posted on
                        {{ $afterInspection->inventory_posted_at->format('d M Y, h:i A') }}.
                    </p>
                </div>
            </div>
        </div>
    @endif

    <div class="flex justify-start">
        <a href="{{ route('after-inspections.create') }}"
           class="text-sm font-medium text-gray-600 hover:text-gray-900">
            ← Create another After Inspection
        </a>
    </div>
</div>
@endsection