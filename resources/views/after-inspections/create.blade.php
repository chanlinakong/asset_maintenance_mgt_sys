@extends('layouts.app')

@section('content')

@php
    $oldResults = old('results', []);

    $checklistData = $checklistItems->map(function ($item) use ($oldResults) {
        $oldResult = $oldResults[$item->id] ?? [];

        return [
            'id' => $item->id,
            'name' => $item->name,
            'attachment_token' => $oldResult['attachment_token']
                ?? (string) \Illuminate\Support\Str::uuid(),
        ];
    })->values();
@endphp

<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-semibold text-gray-900">
                Create After Inspection
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Select an asset and record its after-inspection activities.
            </p>
        </div>

        <a href="{{ url()->previous() }}"
            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back
        </a>
    </div>

    {{-- Flash message --}}
    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Validation errors --}}
    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3">
            <p class="text-sm font-semibold text-red-800">
                Please check the following errors:
            </p>

            <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Vehicle selection --}}
    <div class="rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 px-5 py-4">
            <h2 class="text-base font-semibold text-gray-900">
                Select Vehicle
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                Select a vehicle to automatically load its After Inspection checklist.
            </p>
        </div>

        <div class="p-5">
            <form method="GET"
                action="{{ route('after-inspections.create') }}"
                id="vehicleSelectionForm">

                <input type="hidden" name="asset_type" value="vehicle">

                <div class="max-w-xl">
                    <label for="asset_id"
                        class="mb-1.5 block text-sm font-medium text-gray-700">
                        Vehicle <span class="text-red-500">*</span>
                    </label>

                    <select name="asset_id" id="asset_id" required
                        onchange="this.form.requestSubmit()"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

                        <option value="">Select a vehicle</option>

                        @foreach ($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}"
                                @selected((string) ($assetId ?? request('asset_id')) === (string) $vehicle->id)>
                                {{ $vehicle->vehicle_code }} — {{ $vehicle->name }}
                            </option>
                        @endforeach

                    </select>

                    <p class="mt-2 text-xs text-gray-500">
                        The vehicle checklist will load automatically after selection.
                    </p>
                </div>
            </form>
        </div>
    </div>

    {{-- Selected asset and checklist --}}
    @if ($asset)

        <div
            x-data="afterInspectionCreate(
                @js($checklistData),
                @js($oldResults),
                {
                    uploadUrl: @js(route('after-inspections.attachments.temporary.store')),
                    deleteUrl: @js(url('/after-inspections/attachments/temporary')),
                    csrf: @js(csrf_token()),
                    maxFileSize: 10 * 1024 * 1024
                }
            )"
            class="space-y-6">

            <form method="POST"
                action="{{ route('after-inspections.store') }}"
                class="space-y-6">

                @csrf

                <input type="hidden" name="asset_type" value="vehicle">
                <input type="hidden" name="asset_id" value="{{ $asset->id }}">

                {{-- Asset information --}}
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm">

                    <div class="border-b border-gray-200 px-5 py-4">
                        <h2 class="text-base font-semibold text-gray-900">
                            After Inspection Information
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">

                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                                Vehicle Code
                            </p>
                            <p class="mt-1 text-sm font-semibold text-gray-900">
                                {{ $asset->vehicle_code }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                                Vehicle Name
                            </p>
                            <p class="mt-1 text-sm font-semibold text-gray-900">
                                {{ $asset->name ?? '-' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                                Performed By
                            </p>
                            <p class="mt-1 text-sm font-semibold text-gray-900">
                                {{ auth()->user()->name }}
                            </p>
                        </div>

                    </div>

                    <div class="grid grid-cols-1 gap-5 border-t border-gray-200 p-5 md:grid-cols-2">

                        <div>
                            <label for="performed_at"
                                class="mb-1.5 block text-sm font-medium text-gray-700">
                                Performed At <span class="text-red-500">*</span>
                            </label>

                            <input type="datetime-local"
                                id="performed_at"
                                name="performed_at"
                                value="{{ old('performed_at', now()->format('Y-m-d\TH:i')) }}"
                                required
                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Status
                            </label>
                            <div class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-700">
                                Draft
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label for="general_notes"
                                class="mb-1.5 block text-sm font-medium text-gray-700">
                                General Notes
                            </label>

                            <textarea id="general_notes"
                                name="general_notes"
                                rows="2"
                                maxlength="5000"
                                placeholder="Enter general remarks..."
                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('general_notes') }}</textarea>
                        </div>

                    </div>
                </div>

                {{-- Checklist table --}}
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm">

                    <div class="border-b border-gray-200 px-5 py-4">
                        <h2 class="text-base font-semibold text-gray-900">
                            After Inspection Checklist
                        </h2>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $checklistItems->count() }} checklist items.
                            Manage tasks, spare parts and attachments directly in each row.
                        </p>
                    </div>

                    @if ($checklistItems->isEmpty())

                        <div class="m-5 rounded-lg border border-amber-200 bg-amber-50 p-4">
                            <p class="text-sm font-medium text-amber-800">
                                No active checklist items found.
                            </p>
                            <p class="mt-1 text-xs text-amber-700">
                                Configure the After Inspection checklist for this asset type first.
                            </p>
                        </div>

                    @else

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">

                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="w-12 px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            #
                                        </th>
                                        <th class="min-w-48 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Item
                                        </th>
                                        <th class="min-w-64 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Part Name / Code
                                        </th>
                                        <th class="w-28 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Quantity
                                        </th>
                                        <th class="w-28 px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Task
                                        </th>
                                        <th class="min-w-64 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Other / Attachments
                                        </th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-gray-200 bg-white">

                                    @foreach ($checklistItems as $index => $item)

                                        <tr class="align-middle hover:bg-gray-50">

                                            {{-- Number and attachment token --}}
                                            <td class="px-3 py-3 text-center text-sm text-gray-500">
                                                {{ $index + 1 }}

                                                <input type="hidden"
                                                    name="results[{{ $item->id }}][attachment_token]"
                                                    :value="results[{{ $item->id }}].attachment_token">
                                            </td>

                                            {{-- Item --}}
                                            <td class="px-3 py-3 text-sm font-medium text-gray-900">
                                                {{ $item->name }}
                                            </td>

                                            {{-- Part name/code button --}}
                                            <td class="px-3 py-3">

                                                <button type="button"
                                                    @click="openPartsModal({{ $item->id }})"
                                                    class="flex min-h-9 w-full items-center justify-between gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-left text-sm shadow-sm transition hover:border-indigo-400 hover:bg-indigo-50">

                                                    <span class="min-w-0">
                                                        <template x-if="results[{{ $item->id }}].parts.length === 0">
                                                            <span class="text-gray-400">
                                                                Select spare part...
                                                            </span>
                                                        </template>

                                                        <template x-if="results[{{ $item->id }}].parts.length > 0">
                                                            <span class="font-medium text-gray-800"
                                                                x-text="partSummary({{ $item->id }})">
                                                            </span>
                                                        </template>
                                                    </span>

                                                    <svg class="h-4 w-4 shrink-0 text-gray-500"
                                                        fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor" stroke-width="1.8">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M8 5h8m-8 4h8m-8 4h5m-9 6h14a2 2 0 002-2V3a2 2 0 00-2-2H6a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                                    </svg>
                                                </button>

                                                {{-- Hidden spare-part data --}}
                                                <template x-for="(part, partIndex) in results[{{ $item->id }}].parts"
                                                    :key="part.key">

                                                    <div>
                                                        <input type="hidden"
                                                            :name="'results[{{ $item->id }}][parts][' + partIndex + '][is_customer_part]'"
                                                            :value="part.is_customer_part ? 1 : 0">

                                                        <input type="hidden"
                                                            :name="'results[{{ $item->id }}][parts][' + partIndex + '][part_id]'"
                                                            :value="part.is_customer_part ? '' : part.part_id">

                                                        <input type="hidden"
                                                            :name="'results[{{ $item->id }}][parts][' + partIndex + '][warehouse_id]'"
                                                            :value="part.is_customer_part ? '' : part.warehouse_id">

                                                        <input type="hidden"
                                                            :name="'results[{{ $item->id }}][parts][' + partIndex + '][part_code]'"
                                                            :value="part.is_customer_part ? part.part_code : ''">

                                                        <input type="hidden"
                                                            :name="'results[{{ $item->id }}][parts][' + partIndex + '][part_name]'"
                                                            :value="part.is_customer_part ? part.part_name : ''">

                                                        <input type="hidden"
                                                            :name="'results[{{ $item->id }}][parts][' + partIndex + '][quantity]'"
                                                            :value="part.quantity">
                                                    </div>

                                                </template>
                                            </td>

                                            {{-- Quantity --}}
                                            <td class="px-3 py-3 text-sm text-gray-700">
                                                <template x-if="results[{{ $item->id }}].parts.length === 0">
                                                    <span class="text-gray-400">-</span>
                                                </template>

                                                <template x-if="results[{{ $item->id }}].parts.length > 0">
                                                    <div class="space-y-1">
                                                        <template x-for="(part, partIndex) in results[{{ $item->id }}].parts"
                                                            :key="part.key">
                                                            <p class="text-xs tabular-nums"
                                                                x-text="part.quantity"></p>
                                                        </template>
                                                    </div>
                                                </template>
                                            </td>

                                            {{-- Task --}}
                                            <td class="px-3 py-3 text-center">
                                                <input type="hidden"
                                                    :name="'results[{{ $item->id }}][is_completed]'"
                                                    value="0">

                                                <input type="checkbox"
                                                    :checked="results[{{ $item->id }}].is_completed"
                                                    @change="results[{{ $item->id }}].is_completed = $event.target.checked"
                                                    name="results[{{ $item->id }}][is_completed]"
                                                    value="1"
                                                    class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                            </td>

                                            {{-- Other and attachments --}}
                                            <td class="px-3 py-3">
                                                <div class="flex min-w-64 items-center gap-2">

                                                    <input type="text"
                                                        name="results[{{ $item->id }}][other]"
                                                        x-model="results[{{ $item->id }}].other"
                                                        maxlength="2000"
                                                        placeholder="Other remarks..."
                                                        class="min-w-0 flex-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

                                                    <button type="button"
                                                        @click="openAttachmentModal({{ $item->id }})"
                                                        title="Manage attachments"
                                                        class="relative inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-600 shadow-sm transition hover:border-indigo-400 hover:bg-indigo-50 hover:text-indigo-600">

                                                        <svg class="h-5 w-5" fill="none"
                                                            viewBox="0 0 24 24"
                                                            stroke="currentColor" stroke-width="1.8">
                                                            <path stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                d="M15.5 6.5l-7.8 7.8a2.5 2.5 0 103.5 3.5l8-8a4 4 0 10-5.7-5.7l-9 9a5.5 5.5 0 107.8 7.8l7.2-7.2" />
                                                        </svg>

                                                        <span x-show="attachmentCount({{ $item->id }}) > 0"
                                                            x-text="attachmentCount({{ $item->id }})"
                                                            class="absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-indigo-600 px-1 text-[10px] font-semibold text-white">
                                                        </span>
                                                    </button>
                                                </div>
                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>
                            </table>
                        </div>

                        <div class="border-t border-gray-200 px-5 py-3">
                            <p class="text-xs text-gray-500">
                                Manage spare parts using the part field. Use the attachment icon to upload supporting photographs and documents for each checklist item.
                            </p>
                        </div>

                    @endif

                    {{-- Form actions --}}
                    <div class="flex flex-col-reverse gap-3 border-t border-gray-200 p-5 sm:flex-row sm:justify-end">

                        <a href="{{ route('after-inspections.create') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
                            Cancel
                        </a>

                        <button type="submit"
                            @disabled($checklistItems->isEmpty())
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">

                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M5 13l4 4L19 7" />
                            </svg>

                            Create After Inspection
                        </button>

                    </div>

                </div>

            </form>

            {{-- Spare-part modal --}}
            <div x-cloak x-show="modalOpen"
                x-transition.opacity
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/50 p-4"
                @keydown.escape.window="closePartsModal()">

                <div x-show="modalOpen" x-transition
                    @click.outside="closePartsModal()"
                    class="my-auto w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-xl">

                    <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">
                                Manage Spare Parts
                            </h3>
                            <p class="mt-1 text-xs text-gray-500"
                                x-text="currentItemName"></p>
                        </div>

                        <button type="button" @click="closePartsModal()"
                            class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                            <svg class="h-5 w-5" fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="max-h-[75vh] space-y-5 overflow-y-auto p-5">

                        <div>
                            <h4 class="mb-2 text-sm font-semibold text-gray-800">
                                Selected Parts
                            </h4>

                            <template x-if="modalResult && results[modalResult].parts.length === 0">
                                <div class="rounded-lg border border-dashed border-gray-300 px-4 py-5 text-center text-sm text-gray-400">
                                    No spare parts selected.
                                </div>
                            </template>

                            <div class="space-y-2">
                                <template x-for="(part, index) in modalResult ? results[modalResult].parts : []"
                                    :key="part.key">

                                    <div class="flex items-start justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3">

                                        <div class="min-w-0">
                                            <p class="break-words text-sm font-medium text-gray-800"
                                                x-text="partLabel(part)"></p>

                                            <p class="mt-1 text-xs text-gray-500">
                                                <span x-text="part.is_customer_part ? 'Customer Part' : 'Company Part'"></span>
                                                · Qty:
                                                <span x-text="part.quantity"></span>
                                            </p>

                                            <p x-show="!part.is_customer_part"
                                                class="mt-1 text-xs text-gray-500"
                                                x-text="warehouseLabel(part.warehouse_id)">
                                            </p>
                                        </div>

                                        <button type="button"
                                            @click="removePart(index)"
                                            class="shrink-0 text-xs font-medium text-red-600 hover:text-red-700">
                                            Remove
                                        </button>

                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="border-t border-gray-200 pt-4">
                            <h4 class="mb-3 text-sm font-semibold text-gray-800">
                                Add Spare Part
                            </h4>

                            <label class="mb-4 flex cursor-pointer items-center gap-2">
                                <input type="checkbox"
                                    x-model="draft.is_customer_part"
                                    @change="resetDraftSource()"
                                    class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">

                                <span class="text-sm font-medium text-gray-700">
                                    Customer Spare Part
                                </span>
                            </label>

                            <div x-show="!draft.is_customer_part"
                                x-cloak
                                class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                                <div>
                                    <label class="block text-xs font-medium text-gray-600">
                                        Company Part <span class="text-red-500">*</span>
                                    </label>

                                    <select x-model="draft.part_id"
                                        class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

                                        <option value="">Select part</option>

                                        @foreach ($parts as $part)
                                            <option value="{{ $part->id }}">
                                                {{ $part->part_code }} — {{ $part->name }}
                                            </option>
                                        @endforeach

                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-gray-600">
                                        Warehouse <span class="text-red-500">*</span>
                                    </label>

                                    <select x-model="draft.warehouse_id"
                                        class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

                                        <option value="">Select warehouse</option>

                                        @foreach ($warehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}">
                                                {{ $warehouse->warehouse_code }} — {{ $warehouse->name }}
                                            </option>
                                        @endforeach

                                    </select>
                                </div>
                            </div>

                            <div x-show="draft.is_customer_part"
                                x-cloak
                                class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                                <div>
                                    <label class="block text-xs font-medium text-gray-600">
                                        Customer Part Code <span class="text-red-500">*</span>
                                    </label>

                                    <input type="text"
                                        x-model="draft.part_code"
                                        maxlength="50"
                                        placeholder="Enter part code"
                                        class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-gray-600">
                                        Customer Part Name <span class="text-red-500">*</span>
                                    </label>

                                    <input type="text"
                                        x-model="draft.part_name"
                                        maxlength="150"
                                        placeholder="Enter part name"
                                        class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                            </div>

                            <div class="mt-4 max-w-xs">
                                <label class="block text-xs font-medium text-gray-600">
                                    Quantity <span class="text-red-500">*</span>
                                </label>

                                <input type="number"
                                    x-model="draft.quantity"
                                    min="0.001"
                                    step="0.001"
                                    placeholder="0.000"
                                    class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <p x-show="modalError"
                                x-text="modalError"
                                class="mt-3 text-sm text-red-600">
                            </p>

                            <div class="mt-4 flex justify-end">
                                <button type="button"
                                    @click="addDraftPart()"
                                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">

                                    <svg class="h-4 w-4" fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="1.8">
                                        <path stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M12 4v16m8-8H4" />
                                    </svg>

                                    Add Part
                                </button>
                            </div>
                        </div>

                    </div>

                    <div class="flex justify-end border-t border-gray-200 bg-gray-50 px-5 py-3">
                        <button type="button"
                            @click="closePartsModal()"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Done
                        </button>
                    </div>

                </div>
            </div>

            {{-- Attachment modal --}}
            <div x-cloak x-show="attachmentModalOpen"
                x-transition.opacity
                class="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto bg-gray-900/50 p-4"
                @keydown.escape.window="closeAttachmentModal()">

                <div x-show="attachmentModalOpen"
                    x-transition
                    @click.outside="closeAttachmentModal()"
                    class="my-auto w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-xl">

                    {{-- Header --}}
                    <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">

                        <div>
                            <h3 class="text-base font-semibold text-gray-900">
                                Checklist Attachments
                            </h3>

                            <p class="mt-1 text-xs text-gray-500"
                                x-text="attachmentItemName">
                            </p>
                        </div>

                        <button type="button"
                            @click="closeAttachmentModal()"
                            class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">

                            <svg class="h-5 w-5" fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.8">
                                <path stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>

                    </div>

                    <div class="max-h-[75vh] space-y-5 overflow-y-auto p-5">

                        {{-- Attachment type --}}
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Attachment Type
                            </label>

                            <select x-model="attachmentType"
                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

                                <option value="before">Before</option>
                                <option value="during">During</option>
                                <option value="after">After</option>
                                <option value="other">Other</option>

                            </select>
                        </div>

                        {{-- Upload area --}}
                        <div
                            @dragover.prevent="attachmentDragging = true"
                            @dragleave.prevent="attachmentDragging = false"
                            @drop.prevent="handleAttachmentDrop($event)"
                            :class="attachmentDragging
                                ? 'border-indigo-500 bg-indigo-50'
                                : 'border-gray-300 bg-gray-50'"
                            class="rounded-xl border-2 border-dashed p-6 text-center transition">

                            <svg class="mx-auto h-9 w-9 text-gray-400"
                                fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M12 16V4m0 0L7 9m5-5l5 5M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3" />
                            </svg>

                            <p class="mt-3 text-sm font-medium text-gray-700">
                                Drag and drop files here
                            </p>

                            <p class="mt-1 text-xs text-gray-500">
                                JPG, JPEG, PNG, WEBP or PDF. Maximum 10 MB per file.
                            </p>

                            <label class="mt-4 inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">

                                <svg class="h-4 w-4" fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.8">
                                    <path stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 4v16m8-8H4" />
                                </svg>

                                Browse Files

                                <input type="file"
                                    class="hidden"
                                    multiple
                                    accept=".jpg,.jpeg,.png,.webp,.pdf"
                                    @change="handleAttachmentSelection($event)">
                            </label>

                        </div>

                        <p x-show="attachmentError"
                            x-text="attachmentError"
                            class="text-sm text-red-600">
                        </p>

                        {{-- Uploaded files --}}
                        <div>
                            <div class="mb-3 flex items-center justify-between">
                                <h4 class="text-sm font-semibold text-gray-800">
                                    Uploaded Attachments
                                </h4>

                                <span class="text-xs text-gray-500"
                                    x-text="attachmentCount(attachmentModalResult) + ' files'">
                                </span>
                            </div>

                            <template x-if="attachmentModalResult && attachments[attachmentModalResult].length === 0">
                                <div class="rounded-lg border border-dashed border-gray-300 px-4 py-6 text-center">
                                    <svg class="mx-auto h-8 w-8 text-gray-300"
                                        fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="1.6">
                                        <path stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2zM14 3v5h5M9 13h6M9 17h6" />
                                    </svg>

                                    <p class="mt-2 text-sm text-gray-500">
                                        No attachments uploaded yet.
                                    </p>
                                </div>
                            </template>

                            <div class="space-y-2">

                                <template x-for="attachment in (attachmentModalResult ? attachments[attachmentModalResult] : [])"
                                    :key="attachment.id">

                                    <div class="flex items-center gap-3 rounded-lg border border-gray-200 bg-white p-3">

                                        {{-- File icon --}}
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">

                                            <template x-if="isImage(attachment.file_name)">
                                                <svg class="h-5 w-5" fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor" stroke-width="1.7">
                                                    <path stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M4 5h16v14H4zM8 14l2-2 3 3 2-2 3 3M9 9h.01" />
                                                </svg>
                                            </template>

                                            <template x-if="!isImage(attachment.file_name)">
                                                <svg class="h-5 w-5" fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor" stroke-width="1.7">
                                                    <path stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2zM14 3v5h5" />
                                                </svg>
                                            </template>

                                        </div>

                                        {{-- File details --}}
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-medium text-gray-800"
                                                x-text="attachment.file_name">
                                            </p>

                                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                                                <span x-text="formatFileSize(attachment.file_size)"></span>

                                                <span>·</span>

                                                <span class="capitalize"
                                                    x-text="attachment.attachment_type">
                                                </span>
                                            </div>
                                        </div>

                                        {{-- View --}}
                                        <a x-show="attachment.url"
                                            :href="attachment.url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="shrink-0 rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-indigo-600"
                                            title="View attachment">

                                            <svg class="h-4 w-4" fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                        </a>

                                        {{-- Delete --}}
                                        <button type="button"
                                            @click="deleteTemporaryAttachment(attachment)"
                                            :disabled="deletingAttachments.includes(attachment.id)"
                                            class="shrink-0 rounded-lg p-2 text-gray-400 hover:bg-red-50 hover:text-red-600 disabled:opacity-50"
                                            title="Delete attachment">

                                            <svg class="h-4 w-4" fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3" />
                                            </svg>
                                        </button>

                                    </div>

                                </template>

                            </div>
                        </div>

                        {{-- Upload progress --}}
                        <div x-show="uploadQueue.length > 0" class="space-y-2">

                            <h4 class="text-sm font-semibold text-gray-800">
                                Upload Queue
                            </h4>

                            <template x-for="(upload, index) in uploadQueue"
                                :key="upload.key">

                                <div class="rounded-lg border border-gray-200 p-3">

                                    <div class="flex items-center justify-between gap-3">
                                        <p class="min-w-0 truncate text-xs font-medium text-gray-700"
                                            x-text="upload.file.name">
                                        </p>

                                        <span class="shrink-0 text-xs"
                                            :class="upload.status === 'error'
                                                ? 'text-red-600'
                                                : upload.status === 'success'
                                                    ? 'text-green-600'
                                                    : 'text-gray-500'"
                                            x-text="upload.statusText">
                                        </span>
                                    </div>

                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100">
                                        <div class="h-full rounded-full bg-indigo-600 transition-all"
                                            :style="`width: ${upload.progress}%`">
                                        </div>
                                    </div>

                                    <p x-show="upload.error"
                                        class="mt-1 text-xs text-red-600"
                                        x-text="upload.error">
                                    </p>

                                </div>

                            </template>
                        </div>

                    </div>

                    {{-- Footer --}}
                    <div class="flex justify-end border-t border-gray-200 bg-gray-50 px-5 py-3">

                        <button type="button"
                            @click="closeAttachmentModal()"
                            :disabled="activeUploads > 0"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50">
                            Done
                        </button>

                    </div>

                </div>
            </div>

        </div>

    @endif

</div>

<script>
    function afterInspectionCreate(checklistItems, oldResults = {}, config = {}) {
        return {
            results: Object.fromEntries(
                checklistItems.map(item => {
                    const id = String(item.id);
                    const oldResult = oldResults[id] ?? {};

                    return [
                        id,
                        {
                            name: item.name,
                            attachment_token: item.attachment_token,

                            is_completed:
                                String(oldResult.is_completed ?? '0') === '1',

                            other: oldResult.other ?? '',

                            parts: (oldResult.parts ?? []).map((part, index) => ({
                                key: 'old-' + index,
                                is_customer_part:
                                    String(part.is_customer_part) === '1',
                                part_id: String(part.part_id ?? ''),
                                warehouse_id: String(part.warehouse_id ?? ''),
                                part_code: part.part_code ?? '',
                                part_name: part.part_name ?? '',
                                quantity: String(part.quantity ?? '')
                            }))
                        }
                    ];
                })
            ),

            // Spare parts modal
            modalOpen: false,
            modalResult: null,
            modalError: '',
            nextKey: 1,
            draft: {},

            // Attachment configuration
            uploadUrl: config.uploadUrl,
            deleteUrl: config.deleteUrl,
            csrf: config.csrf,
            maxFileSize: config.maxFileSize ?? 10485760,

            // Attachment state
            attachments: {},
            attachmentModalOpen: false,
            attachmentModalResult: null,
            attachmentType: 'before',
            attachmentDragging: false,
            attachmentError: '',
            uploadQueue: [],
            activeUploads: 0,
            deletingAttachments: [],
            uploadCounter: 0,

            init() {
                this.resetDraftSource();

                for (const id of Object.keys(this.results)) {
                    this.attachments[id] = [];
                }
            },

            get currentItemName() {
                return this.modalResult
                    ? this.results[this.modalResult].name
                    : '';
            },

            get attachmentItemName() {
                return this.attachmentModalResult
                    ? this.results[this.attachmentModalResult].name
                    : '';
            },

            // --------------------------------------------------
            // Spare parts
            // --------------------------------------------------

            resetDraftSource() {
                if (this.draft.is_customer_part) {
                    this.draft.part_id = '';
                    this.draft.warehouse_id = '';
                } else {
                    this.draft.part_code = '';
                    this.draft.part_name = '';
                }
            },

            newDraft() {
                return {
                    is_customer_part: false,
                    part_id: '',
                    warehouse_id: '',
                    part_code: '',
                    part_name: '',
                    quantity: ''
                };
            },

            openPartsModal(resultId) {
                this.modalResult = String(resultId);
                this.modalError = '';
                this.draft = this.newDraft();
                this.modalOpen = true;
            },

            closePartsModal() {
                this.modalOpen = false;
                this.modalResult = null;
                this.modalError = '';
            },

            addDraftPart() {
                this.modalError = '';

                const quantity = Number(this.draft.quantity);

                if (!Number.isFinite(quantity) || quantity <= 0) {
                    this.modalError = 'Enter a quantity greater than zero.';
                    return;
                }

                if (this.draft.is_customer_part) {
                    if (
                        !this.draft.part_code.trim() ||
                        !this.draft.part_name.trim()
                    ) {
                        this.modalError =
                            'Enter both customer part code and name.';
                        return;
                    }
                } else {
                    if (!this.draft.part_id || !this.draft.warehouse_id) {
                        this.modalError =
                            'Select a company part and warehouse.';
                        return;
                    }
                }

                this.results[this.modalResult].parts.push({
                    key: 'part-' + this.nextKey++,
                    is_customer_part: this.draft.is_customer_part,
                    part_id: this.draft.is_customer_part
                        ? ''
                        : String(this.draft.part_id),
                    warehouse_id: this.draft.is_customer_part
                        ? ''
                        : String(this.draft.warehouse_id),
                    part_code: this.draft.is_customer_part
                        ? this.draft.part_code.trim()
                        : '',
                    part_name: this.draft.is_customer_part
                        ? this.draft.part_name.trim()
                        : '',
                    quantity: quantity.toFixed(3)
                });

                this.draft = this.newDraft();
            },

            removePart(index) {
                this.results[this.modalResult].parts.splice(index, 1);
            },

            partLabel(part) {
                if (part.is_customer_part) {
                    return `${part.part_code} — ${part.part_name}`;
                }

                const selected = @js($parts->mapWithKeys(fn($part) => [
                    (string) $part->id => $part->part_code . ' — ' . $part->name
                ]));

                return selected[part.part_id] ?? 'Company part';
            },

            warehouseLabel(warehouseId) {
                const selected = @js($warehouses->mapWithKeys(fn($warehouse) => [
                    (string) $warehouse->id => $warehouse->warehouse_code . ' — ' . $warehouse->name
                ]));

                return selected[warehouseId] ?? '';
            },

            partSummary(resultId) {
                const parts = this.results[resultId].parts;

                if (parts.length === 0) {
                    return 'Select spare part...';
                }

                if (parts.length === 1) {
                    return this.partLabel(parts[0]);
                }

                return `${parts.length} spare parts selected`;
            },

            // --------------------------------------------------
            // Attachments
            // --------------------------------------------------

            openAttachmentModal(resultId) {
                resultId = String(resultId);

                this.attachmentModalResult = resultId;
                this.attachmentModalOpen = true;
                this.attachmentError = '';
                this.attachmentType = 'before';
                this.uploadQueue = [];
            },

            closeAttachmentModal() {
                if (this.activeUploads > 0) {
                    return;
                }

                this.attachmentModalOpen = false;
                this.attachmentModalResult = null;
                this.attachmentError = '';
                this.attachmentDragging = false;
            },

            attachmentCount(resultId) {
                return this.attachments[String(resultId)]?.length ?? 0;
            },

            isImage(fileName) {
                return /\.(jpg|jpeg|png|webp)$/i.test(fileName ?? '');
            },

            formatFileSize(bytes) {
                bytes = Number(bytes || 0);

                if (bytes < 1024) {
                    return `${bytes} B`;
                }

                if (bytes < 1024 * 1024) {
                    return `${(bytes / 1024).toFixed(1)} KB`;
                }

                return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
            },

            handleAttachmentSelection(event) {
                const files = Array.from(event.target.files || []);

                this.queueAttachmentFiles(files);

                // Allow selecting the same file again.
                event.target.value = '';
            },

            handleAttachmentDrop(event) {
                this.attachmentDragging = false;

                const files = Array.from(event.dataTransfer.files || []);

                this.queueAttachmentFiles(files);
            },

            queueAttachmentFiles(files) {
                this.attachmentError = '';

                if (!this.attachmentModalResult) {
                    return;
                }

                const allowedExtensions = [
                    'jpg', 'jpeg', 'png', 'webp', 'pdf'
                ];

                for (const file of files) {
                    const extension = file.name.split('.').pop().toLowerCase();

                    if (!allowedExtensions.includes(extension)) {
                        this.attachmentError =
                            `${file.name}: Unsupported file type.`;
                        continue;
                    }

                    if (file.size > this.maxFileSize) {
                        this.attachmentError =
                            `${file.name}: File exceeds the 10 MB limit.`;
                        continue;
                    }

                    if (file.size === 0) {
                        this.attachmentError =
                            `${file.name}: Empty files are not allowed.`;
                        continue;
                    }

                    const queueItem = {
                        key: ++this.uploadCounter,
                        file,
                        progress: 0,
                        status: 'uploading',
                        statusText: 'Uploading...',
                        error: ''
                    };

                    this.uploadQueue.push(queueItem);

                    this.uploadAttachment(queueItem);
                }
            },

            uploadAttachment(queueItem) {
                const resultId = this.attachmentModalResult;

                if (!resultId) {
                    return;
                }

                const token = this.results[resultId].attachment_token;

                const formData = new FormData();

                formData.append('file', queueItem.file);
                formData.append('upload_token', token);
                formData.append('attachment_type', this.attachmentType);

                const xhr = new XMLHttpRequest();

                this.activeUploads++;

                xhr.open('POST', this.uploadUrl);
                xhr.setRequestHeader('X-CSRF-TOKEN', this.csrf);
                xhr.setRequestHeader('Accept', 'application/json');

                xhr.upload.addEventListener('progress', event => {
                    if (event.lengthComputable) {
                        queueItem.progress = Math.round(
                            (event.loaded / event.total) * 100
                        );
                    }
                });

                xhr.addEventListener('load', () => {
    this.activeUploads--;

    let response = {};

    try {
        response = JSON.parse(xhr.responseText);
    } catch {
        response = {};
    }

    if (xhr.status >= 200 && xhr.status < 300) {
        const attachment =
            response.attachment ?? response.data ?? response;

        if (!attachment.id) {
            queueItem.status = 'error';
            queueItem.statusText = 'Failed';
            queueItem.error =
                'The server returned an invalid attachment response.';
            return;
        }

        // Add the successfully uploaded file to Uploaded Attachments.
        this.attachments[resultId].push({
            id: attachment.id,
            file_name: attachment.file_name,
            file_size: attachment.file_size,
            attachment_type: attachment.attachment_type,
            url: attachment.url ?? null
        });

        // Remove successful upload from the queue.
        this.uploadQueue = this.uploadQueue.filter(
            item => item.key !== queueItem.key
        );

    } else {
        // Keep failed uploads visible so the user can see the error.
        queueItem.status = 'error';
        queueItem.statusText = 'Failed';

        queueItem.error =
            response.message ??
            response.errors?.file?.[0] ??
            `Upload failed (HTTP ${xhr.status}).`;
    }
});

                xhr.addEventListener('error', () => {
                    this.activeUploads--;

                    queueItem.status = 'error';
                    queueItem.statusText = 'Failed';
                    queueItem.error = 'Network error. Please try again.';
                });

                xhr.addEventListener('abort', () => {
                    this.activeUploads--;

                    queueItem.status = 'error';
                    queueItem.statusText = 'Cancelled';
                    queueItem.error = 'Upload was cancelled.';
                });

                xhr.send(formData);
            },

            async deleteTemporaryAttachment(attachment) {
                if (this.deletingAttachments.includes(attachment.id)) {
                    return;
                }

                if (!confirm('Delete this attachment?')) {
                    return;
                }

                const resultId = this.attachmentModalResult;

                if (!resultId) {
                    return;
                }

                this.deletingAttachments.push(attachment.id);

                try {
                    const response = await fetch(
                        `${this.deleteUrl}/${attachment.id}`,
                        {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': this.csrf,
                                'Accept': 'application/json'
                            }
                        }
                    );

                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(
                            data.message ?? 'Unable to delete attachment.'
                        );
                    }

                    this.attachments[resultId] =
                        this.attachments[resultId].filter(
                            item => item.id !== attachment.id
                        );

                } catch (error) {
                    this.attachmentError =
                        error.message ?? 'Unable to delete attachment.';
                } finally {
                    this.deletingAttachments =
                        this.deletingAttachments.filter(
                            id => id !== attachment.id
                        );
                }
            }
        };
    }
</script>

@endsection
