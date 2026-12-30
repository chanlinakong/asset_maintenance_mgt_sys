@use('Illuminate\Support\Facades\Storage')

@extends('layouts.app')

@section('title', 'Spare Part Details')

@section('content')

    <div class="space-y-6">

        {{-- Success Message --}}
        @if (session('success'))
            <div class="rounded-lg bg-green-50 px-4 py-3 text-green-700">
                {{ session('success') }}
            </div>
        @endif

        {{-- Page Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    {{ $part->name }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $part->part_code }}
                </p>
            </div>

            <div class="flex gap-2">

                @if (auth()->user()->role->value === 'admin')
                    <a href="{{ route('parts.edit', $part) }}"
                        class="rounded-lg border border-blue-500 px-4 py-2 text-blue-800 transition-colors hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700 focus:outline-none">
                        Edit
                    </a>
                @endif

                <a href="{{ route('parts.index') }}"
                    class="rounded-lg bg-gray-900 px-4 py-2 text-white transition-colors hover:bg-gray-700 focus:outline-none">
                    Back
                </a>

            </div>

        </div>

        {{-- Part Information --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            <div class="rounded-xl bg-white p-6 shadow-sm lg:col-span-2">

                <h2 class="mb-5 font-semibold text-gray-800">
                    Part Information
                </h2>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                    <div>
                        <p class="text-sm text-gray-500">Part Code</p>
                        <p class="font-medium text-gray-900">
                            {{ $part->part_code }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Part Name</p>
                        <p class="font-medium text-gray-900">
                            {{ $part->name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Category</p>
                        <p class="font-medium text-gray-900">
                            {{ $part->category?->name ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Part Type</p>
                        <p class="font-medium text-gray-900">
                            {{ $part->partType?->name ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Unit</p>
                        <p class="font-medium text-gray-900">
                            {{ $part->partUnit?->name ?? '-' }}
                            @if ($part->partUnit?->abbreviation)
                                ({{ $part->partUnit->abbreviation }})
                            @endif
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Barcode</p>
                        <p class="font-medium text-gray-900">
                            {{ $part->barcode ?: '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Stock Tracking</p>

                        <span @class([
                            'inline-flex rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-green-100 text-green-700' => $part->is_stock_tracked,
                            'bg-gray-100 text-gray-600' => !$part->is_stock_tracked,
                        ])>
                            {{ $part->is_stock_tracked ? 'Stock Tracked' : 'Non-stock' }}
                        </span>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Status</p>

                        <span @class([
                            'inline-flex rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-green-100 text-green-700' => $part->is_active,
                            'bg-red-100 text-red-700' => !$part->is_active,
                        ])>
                            {{ $part->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                </div>

            </div>

            {{-- Notes --}}
            <div class="rounded-xl bg-white p-6 shadow-sm">

                <h2 class="mb-4 font-semibold text-gray-800">
                    Notes
                </h2>

                <p class="whitespace-pre-line text-sm text-gray-600">
                    {{ $part->notes ?: 'No notes available.' }}
                </p>

            </div>

        </div>

        {{-- Pricing Information --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

            <h2 class="mb-5 font-semibold text-gray-800">
                Pricing Information
            </h2>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <div>
                    <p class="text-sm text-gray-500">
                        Default Unit Cost
                    </p>

                    <p class="mt-1 text-lg font-semibold text-gray-900">
                        ${{ number_format((float) $part->default_unit_cost, 2) }}
                    </p>

                    <p class="mt-1 text-xs text-gray-400">
                        Default reference cost per unit.
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">
                        Default Sale Price
                    </p>

                    <p class="mt-1 text-lg font-semibold text-gray-900">
                        ${{ number_format((float) $part->default_sale_price, 2) }}
                    </p>

                    <p class="mt-1 text-xs text-gray-400">
                        Default reference selling price per unit.
                    </p>
                </div>

            </div>

        </div>

        {{-- Inventory Information --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

            <div class="mb-5">
                <h2 class="font-semibold text-gray-800">
                    Inventory Information
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Inventory quantities are managed through inventory transactions.
                </p>
            </div>

            @if ($part->is_stock_tracked)
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                    <div>
                        <p class="text-sm text-gray-500">
                            Total Stock Quantity
                        </p>

                        <p class="mt-1 text-2xl font-bold text-gray-900">
                            {{ number_format((float) $part->total_quantity, 3) }}
                        </p>

                        <p class="mt-1 text-xs text-gray-400">
                            {{ $part->partUnit?->abbreviation ?? ($part->partUnit?->name ?? 'Units') }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">
                            Stock Tracking
                        </p>

                        <p class="mt-1 font-medium text-green-700">
                            Enabled
                        </p>
                    </div>

                </div>

                <div class="mt-5 rounded-lg bg-blue-50 px-4 py-3 text-sm text-blue-700">
                    Stock balances should be updated through receipts, issues,
                    returns, transfers, and adjustments rather than editing
                    the part directly.
                </div>
            @else
                <div class="rounded-lg bg-gray-50 px-4 py-5 text-center">

                    <p class="font-medium text-gray-700">
                        Inventory tracking is disabled.
                    </p>

                    <p class="mt-1 text-sm text-gray-500">
                        This part does not maintain stock quantities.
                    </p>

                </div>
            @endif

        </div>

        {{-- Part Attachments --}}
        <div x-data="partAttachmentPreviews(
            @js(
    $part->attachments
        ->map(
            fn($attachment) => [
                'id' => $attachment->id,
                'name' => $attachment->original_name,
                'size' => $attachment->file_size,
                'extension' => strtolower(pathinfo($attachment->original_name, PATHINFO_EXTENSION)),
                'url' => Storage::disk('public')->url($attachment->file_path),
                'preview' => null,
            ],
        )
        ->values(),
)
        )" x-init="initialize()"
            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

            <div class="mb-4 flex items-center justify-between gap-3">

                <div>
                    <h3 class="text-lg font-semibold text-gray-800">
                        Part Attachments
                    </h3>

                    <p class="text-sm text-gray-500">
                        Documents, images, and files associated with this spare part.
                    </p>
                </div>

                <span class="shrink-0 rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700"
                    x-text="files.length + ' Files'">
                </span>

            </div>

            {{-- Attachment List --}}
            <div>

                <template x-for="attachment in visibleFiles" :key="attachment.id">

                    <div class="flex items-center gap-3 border-t border-gray-100 py-3">

                        {{-- Thumbnail --}}
                        <a :href="attachment.url" target="_blank" rel="noopener noreferrer"
                            class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-50"
                            :title="'View ' + attachment.name">

                            <template x-if="attachment.preview">
                                <img :src="attachment.preview" :alt="attachment.name" class="h-full w-full object-cover">
                            </template>

                            <template x-if="!attachment.preview">
                                <div class="flex flex-col items-center justify-center gap-1">

                                    <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">

                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                            d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M8 13h8M8 17h8" />
                                    </svg>

                                    <span class="text-[9px] font-semibold uppercase text-gray-500"
                                        x-text="attachment.extension">
                                    </span>

                                </div>
                            </template>

                        </a>

                        {{-- File Information --}}
                        <div class="min-w-0 flex-1">

                            <a :href="attachment.url" target="_blank" rel="noopener noreferrer"
                                class="block truncate text-sm font-medium text-gray-800 hover:text-blue-600"
                                x-text="attachment.name" :title="attachment.name">
                            </a>

                            <p class="mt-1 text-xs text-gray-500">

                                <span x-text="(attachment.size / 1024).toFixed(1) + ' KB'"></span>

                                <span class="mx-1">·</span>

                                <span class="uppercase" x-text="attachment.extension"></span>

                            </p>

                        </div>

                        {{-- View --}}
                        <a :href="attachment.url" target="_blank" rel="noopener noreferrer"
                            :aria-label="'View ' + attachment.name"
                            class="shrink-0 rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-blue-600">

                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />

                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z" />

                            </svg>

                        </a>

                    </div>

                </template>

            </div>

            {{-- Empty State --}}
            <template x-if="files.length === 0">

                <div class="border-t border-gray-100 py-8 text-center">

                    <svg class="mx-auto mb-2 h-8 w-8 text-gray-300" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">

                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6" />

                    </svg>

                    <p class="text-sm text-gray-500">
                        No attachments uploaded for this spare part.
                    </p>

                </div>

            </template>

            {{-- Show More / Show Less --}}
            <div x-show="files.length > 5"
                class="mt-3 flex items-center justify-center gap-3 border-t border-gray-100 pt-3">

                <button type="button" x-show="hasMore" @click="loadMore()"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium text-blue-600 transition hover:bg-blue-50">

                    Show more

                    <span class="text-xs text-gray-400" x-text="'(' + (files.length - visibleCount) + ' remaining)'">
                    </span>

                </button>

                <button type="button" x-show="visibleCount > 5" @click="visibleCount = 5"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100">

                    Show less

                </button>

            </div>

        </div>

        {{-- Maintenance Usage History --}}
        <div class="rounded-xl bg-white shadow-sm">

            <div class="flex flex-col gap-3 border-b px-6 py-5 sm:flex-row sm:items-center sm:justify-between">

                <div>
                    <h2 class="font-semibold text-gray-800">
                        Maintenance Usage History
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Maintenance records where this spare part has been used.
                    </p>
                </div>

            </div>

            @if ($part->maintenanceParts->isNotEmpty())

                {{-- Desktop Table --}}
                <div class="hidden overflow-x-auto md:block">

                    <table class="w-full min-w-[700px] text-left text-sm">

                        <thead class="border-b bg-gray-50 text-xs uppercase text-gray-500">

                            <tr>
                                <th class="px-6 py-3">Reported</th>
                                <th class="px-6 py-3">Maintenance</th>
                                <th class="px-6 py-3">Vehicle</th>
                                <th class="px-6 py-3">Quantity</th>
                                <th class="px-6 py-3">Unit Cost</th>
                                <th class="px-6 py-3">Total Cost</th>
                                <th class="px-6 py-3">Action</th>
                            </tr>

                        </thead>

                        <tbody class="divide-y">

                            @foreach ($part->maintenanceParts as $maintenancePart)
                                @php
                                    $maintenance = $maintenancePart->maintenanceRecord;
                                @endphp

                                @if ($maintenance)
                                    <tr class="hover:bg-gray-50">

                                        <td class="whitespace-nowrap px-6 py-4 text-gray-600">
                                            {{ $maintenance->reported_at?->format('d M Y H:i') ?? '-' }}
                                        </td>

                                        <td class="px-6 py-4 font-medium text-blue-600">
                                            {{ $maintenance->title }}
                                        </td>

                                        <td class="px-6 py-4">
                                            {{ $maintenance->vehicle?->vehicle_code ?? '-' }}
                                        </td>

                                        <td class="px-6 py-4">
                                            {{ number_format((float) $maintenancePart->quantity, 2) }}
                                        </td>

                                        <td class="whitespace-nowrap px-6 py-4">
                                            ${{ number_format((float) $maintenancePart->unit_cost, 2) }}
                                        </td>

                                        <td class="whitespace-nowrap px-6 py-4 font-medium">
                                            ${{ number_format((float) $maintenancePart->total_cost, 2) }}
                                        </td>

                                        <td class="px-6 py-4">

                                            <a href="{{ route('maintenance.show', $maintenance) }}"
                                                class="rounded-lg border px-3 py-1.5 transition-colors hover:border-gray-400 hover:bg-gray-100">
                                                View
                                            </a>

                                        </td>

                                    </tr>
                                @endif
                            @endforeach

                        </tbody>

                    </table>

                </div>

                {{-- Mobile Cards --}}
                <div class="space-y-4 p-4 md:hidden">

                    @foreach ($part->maintenanceParts as $maintenancePart)
                        @php
                            $maintenance = $maintenancePart->maintenanceRecord;
                        @endphp

                        @if ($maintenance)
                            <div class="rounded-xl border border-gray-200 p-4">

                                <div class="flex items-start justify-between gap-3">

                                    <div>
                                        <a href="{{ route('maintenance.show', $maintenance) }}"
                                            class="font-semibold text-blue-600 hover:underline">
                                            {{ $maintenance->title }}
                                        </a>

                                        <p class="mt-1 text-xs text-gray-500">
                                            {{ $maintenance->reported_at?->format('d M Y H:i') ?? '-' }}
                                        </p>
                                    </div>

                                    <span
                                        class="shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">
                                        {{ $maintenance->vehicle?->vehicle_code ?? 'No vehicle' }}
                                    </span>

                                </div>

                                <div class="mt-4 grid grid-cols-2 gap-4 text-sm">

                                    <div>
                                        <p class="text-xs text-gray-500">Quantity</p>
                                        <p class="mt-1 font-medium">
                                            {{ number_format((float) $maintenancePart->quantity, 2) }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-500">Unit Cost</p>
                                        <p class="mt-1 font-medium">
                                            ${{ number_format((float) $maintenancePart->unit_cost, 2) }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-500">Total Cost</p>
                                        <p class="mt-1 font-semibold">
                                            ${{ number_format((float) $maintenancePart->total_cost, 2) }}
                                        </p>
                                    </div>

                                </div>

                                <div class="mt-4 border-t pt-3">

                                    <a href="{{ route('maintenance.show', $maintenance) }}"
                                        class="text-sm font-medium text-blue-600 hover:underline">
                                        View Maintenance →
                                    </a>

                                </div>

                            </div>
                        @endif
                    @endforeach

                </div>
            @else
                <div class="px-6 py-10 text-center">

                    <div class="mb-3 flex justify-center text-gray-300">
                        <svg class="h-9 w-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>

                    <h3 class="font-semibold text-gray-900">
                        No Maintenance Usage
                    </h3>

                    <p class="mx-auto mt-1 max-w-md text-sm text-gray-500">
                        This spare part has not been recorded in any maintenance activity yet.
                    </p>

                </div>

            @endif

        </div>

    </div>

@endsection
