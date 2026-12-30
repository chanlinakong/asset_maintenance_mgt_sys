@extends('layouts.app')

@section('content')

    @php
        use Illuminate\Support\Facades\Storage;
        use Illuminate\Support\Str;

        $oldResults = old('results', []);

        $editResults = $afterInspection->results->mapWithKeys(function ($result) use ($oldResults, $afterInspection) {
            $old = $oldResults[$result->id] ?? [];

            // Prepare existing or old-submitted parts.
            $parts = collect(
                $old['parts'] ??
                    $result->parts->map(function ($part) {
                        return [
                            'key' => 'part-' . $part->id,
                            'is_customer_part' => (bool) $part->is_customer_part,
                            'part_id' => (string) ($part->part_id ?? ''),
                            'warehouse_id' => (string) ($part->warehouse_id ?? ''),
                            'part_code' => $part->is_customer_part ? $part->part_code_snapshot ?? '' : '',
                            'part_name' => $part->is_customer_part ? $part->part_name_snapshot ?? '' : '',
                            'quantity' => (string) $part->quantity,
                            'display_code' => $part->part_code_snapshot ?? '',
                            'display_name' => $part->part_name_snapshot ?? '',
                            'warehouse_name' => $part->warehouse_name_snapshot ?? '',
                        ];
                    }),
            )
                ->values()
                ->map(function ($part, $index) {
                    return array_merge(
                        [
                            'key' => 'part-' . $index,
                            'is_customer_part' => false,
                            'part_id' => '',
                            'warehouse_id' => '',
                            'part_code' => '',
                            'part_name' => '',
                            'quantity' => '',
                            'display_code' => '',
                            'display_name' => '',
                            'warehouse_name' => '',
                        ],
                        $part,
                    );
                });

            // Prepare existing attachments.
            $attachments = $result->attachments
                ->map(function ($attachment) use ($result, $afterInspection) {
                    return [
                        'id' => $attachment->id,
                        'file_name' => $attachment->file_name,
                        'file_size' => $attachment->file_size,
                        'attachment_type' => $attachment->attachment_type,
                        'url' => Storage::disk('public')->url($attachment->file_path),
                        'is_temporary' => false,
                        'delete_url' => route('after-inspections.results.attachments.destroy', [
                            'afterInspection' => $afterInspection,
                            'result' => $result,
                            'attachment' => $attachment,
                        ]),
                    ];
                })
                ->values();

            return [
                (string) $result->id => [
                    'id' => $result->id,
                    'name' => $result->item_name_snapshot,
                    'is_completed' => array_key_exists('is_completed', $old)
                        ? (bool) $old['is_completed']
                        : (bool) $result->is_completed,
                    'other' => $old['other'] ?? ($result->other ?? ''),
                    'parts' => $parts->all(),
                    'attachment_token' => $old['attachment_token'] ?? (string) Str::uuid(),
                    'attachments' => $attachments->all(),
                ],
            ];
        });
    @endphp


    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8" x-data="afterInspectionEdit(
        @js($editResults),
        @js(
    $parts
        ->map(
            fn($part) => [
                'id' => (string) $part->id,
                'code' => $part->part_code,
                'name' => $part->name,
            ],
        )
        ->values(),
),
        @js(
    $warehouses
        ->map(
            fn($warehouse) => [
                'id' => (string) $warehouse->id,
                'code' => $warehouse->warehouse_code,
                'name' => $warehouse->name,
            ],
        )
        ->values(),
)
    )"
        @keydown.escape.window="closeActiveModal()">
        {{-- Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-semibold text-gray-900">
                        Edit After Inspection
                    </h1>

                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">
                        {{ ucfirst(str_replace('_', ' ', $afterInspection->status)) }}
                    </span>
                </div>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $afterInspection->after_inspection_no }}
                </p>
            </div>

            <a href="{{ route('after-inspections.show', $afterInspection) }}"
                class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Cancel
            </a>
        </div>

        {{-- Validation messages --}}
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                <p class="text-sm font-semibold text-red-800">
                    Please correct the following errors:
                </p>

                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="after-inspection-edit-form" method="POST"
            action="{{ route('after-inspections.update', $afterInspection) }}" class="space-y-6"
            @submit="beforeSubmit($event)">
            @csrf
            @method('PUT')

            {{-- Vehicle information --}}
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-5 py-4">
                    <h2 class="text-base font-semibold text-gray-900">
                        Vehicle Information
                    </h2>
                </div>

                <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                            Vehicle Code
                        </p>
                        <p class="mt-1 text-sm font-semibold text-gray-900">
                            {{ $afterInspection->vehicle?->vehicle_code ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                            Vehicle Name
                        </p>
                        <p class="mt-1 text-sm font-semibold text-gray-900">
                            {{ $afterInspection->vehicle?->name ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                            Performed By
                        </p>
                        <p class="mt-1 text-sm font-semibold text-gray-900">
                            {{ $afterInspection->performer?->name ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <label for="performed_at" class="mb-1 block text-sm font-medium text-gray-700">
                            Performed At <span class="text-red-500">*</span>
                        </label>

                        <input type="datetime-local" id="performed_at" name="performed_at" required
                            value="{{ old('performed_at', $afterInspection->performed_at?->format('Y-m-d\TH:i')) }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="general_notes" class="mb-1 block text-sm font-medium text-gray-700">
                            General Notes
                        </label>

                        <textarea id="general_notes" name="general_notes" rows="2" maxlength="5000"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                            placeholder="Enter general notes...">{{ old('general_notes', $afterInspection->general_notes) }}</textarea>
                    </div>
                </div>
            </section>

            {{-- Checklist --}}
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div
                    class="flex flex-col gap-2 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">
                            After Inspection Checklist
                        </h2>
                        <p class="mt-1 text-xs text-gray-500">
                            Update the task, spare parts, remarks, and attachments for each checklist item.
                        </p>
                    </div>

                    <span class="text-xs text-gray-500">
                        {{ $afterInspection->results->count() }} items
                    </span>
                </div>

                @error('results')
                    <div class="border-b border-red-100 bg-red-50 px-5 py-2 text-sm text-red-700">
                        {{ $message }}
                    </div>
                @enderror

                <div class="overflow-x-auto">
                    <table class="min-w-[1120px] w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="w-12 px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    #</th>
                                <th
                                    class="min-w-[190px] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Item</th>
                                <th
                                    class="min-w-[230px] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Part Name / Code</th>
                                <th
                                    class="w-28 px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Quantity</th>
                                <th
                                    class="w-28 px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Task</th>
                                <th
                                    class="min-w-[200px] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Other</th>
                                <th
                                    class="w-24 px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Files</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach ($afterInspection->results as $index => $result)
                                <tr class="align-top hover:bg-gray-50/70">
                                    <td class="px-4 py-3 text-sm text-gray-500">
                                        {{ $index + 1 }}
                                    </td>

                                    <td class="px-4 py-3">
                                        <p class="text-sm font-medium text-gray-900">
                                            {{ $result->item_name_snapshot }}
                                        </p>
                                    </td>

                                    {{-- Spare parts --}}
                                    <td class="px-4 py-3">
                                        <button type="button" @click="openPartsModal('{{ $result->id }}')"
                                            class="w-full rounded-lg border border-dashed border-gray-300 px-3 py-2 text-left transition hover:border-indigo-400 hover:bg-indigo-50/50">
                                            <template x-if="results['{{ $result->id }}'].parts.length === 0">
                                                <span class="inline-flex items-center gap-2 text-sm text-gray-500">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2" d="M12 4v16m8-8H4" />
                                                    </svg>
                                                    Add spare part
                                                </span>
                                            </template>

                                            <template x-if="results['{{ $result->id }}'].parts.length > 0">
                                                <div class="space-y-1.5">
                                                    <template x-for="part in results['{{ $result->id }}'].parts"
                                                        :key="part.key">
                                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                                            <div class="min-w-0">
                                                                <p class="truncate text-sm font-medium text-gray-800"
                                                                    x-text="partLabel(part)"></p>
                                                                <p class="text-xs text-gray-500"
                                                                    x-text="part.is_customer_part ? 'Customer Part' : 'Company Part'">
                                                                </p>
                                                            </div>
                                                            <span
                                                                class="shrink-0 text-xs font-medium tabular-nums text-gray-600"
                                                                x-text="part.quantity || '—'"></span>
                                                        </div>
                                                    </template>

                                                    <span
                                                        class="inline-flex items-center gap-1 text-xs font-medium text-indigo-600">
                                                        Edit spare parts
                                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"
                                                            stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2" d="M9 5l7 7-7 7" />
                                                        </svg>
                                                    </span>
                                                </div>
                                            </template>
                                        </button>
                                    </td>

                                    {{-- Quantities --}}
                                    <td class="px-4 py-3 text-center">
                                        <template x-if="results['{{ $result->id }}'].parts.length === 0">
                                            <span class="text-sm text-gray-400">—</span>
                                        </template>

                                        <template x-if="results['{{ $result->id }}'].parts.length > 0">
                                            <div class="space-y-1.5">
                                                <template x-for="part in results['{{ $result->id }}'].parts"
                                                    :key="part.key">
                                                    <p class="text-sm tabular-nums text-gray-700"
                                                        x-text="part.quantity || '—'"></p>
                                                </template>
                                            </div>
                                        </template>
                                    </td>

                                    {{-- Task status --}}
                                    <td class="px-4 py-3 text-center">
                                        <input type="hidden" :name="'results[{{ $result->id }}][is_completed]'"
                                            :value="results['{{ $result->id }}'].is_completed ? 1 : 0">

                                        <label class="inline-flex cursor-pointer items-center justify-center">
                                            <input type="checkbox" x-model="results['{{ $result->id }}'].is_completed"
                                                class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                            <span class="ml-2 text-xs font-medium"
                                                :class="results['{{ $result->id }}'].is_completed ? 'text-green-700' :
                                                    'text-gray-500'"
                                                x-text="results['{{ $result->id }}'].is_completed ? 'Done' : 'Pending'"></span>
                                        </label>
                                    </td>

                                    {{-- Other remarks --}}
                                    <td class="px-4 py-3">
                                        <input type="text" maxlength="2000"
                                            :name="'results[{{ $result->id }}][other]'"
                                            x-model="results['{{ $result->id }}'].other" placeholder="Other remarks..."
                                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                    </td>

                                    {{-- Attachment button --}}
                                    <td class="px-4 py-3 text-center">
                                        <input type="hidden" :name="'results[{{ $result->id }}][attachment_token]'"
                                            :value="results['{{ $result->id }}'].attachment_token">

                                        <button type="button" @click="openAttachmentsModal('{{ $result->id }}')"
                                            class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                                            title="Manage attachments" aria-label="Manage attachments">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                    d="M21.44 11.05l-9.19 9.19a6 6 0 01-8.49-8.49l9.19-9.19a4 4 0 015.66 5.66l-9.2 9.19a2 2 0 01-2.82-2.82l8.49-8.48" />
                                            </svg>

                                            <span x-show="results['{{ $result->id }}'].attachments.length > 0"
                                                x-text="results['{{ $result->id }}'].attachments.length"
                                                class="absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-indigo-600 px-1 text-[10px] font-semibold text-white"></span>
                                        </button>

                                        <p class="mt-1 text-[10px] text-gray-500">Attachments</p>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Hidden spare-part form values --}}
            <template x-for="(result, resultId) in results" :key="'hidden-' + resultId">
                <template x-for="(part, index) in result.parts" :key="part.key">
                    <div>
                        <input type="hidden" :name="`results[${resultId}][parts][${index}][is_customer_part]`"
                            :value="part.is_customer_part ? 1 : 0">

                        <input type="hidden" :name="`results[${resultId}][parts][${index}][part_id]`"
                            :value="part.is_customer_part ? '' : part.part_id">

                        <input type="hidden" :name="`results[${resultId}][parts][${index}][warehouse_id]`"
                            :value="part.is_customer_part ? '' : part.warehouse_id">

                        <input type="hidden" :name="`results[${resultId}][parts][${index}][part_code]`"
                            :value="part.is_customer_part ? part.part_code : ''">

                        <input type="hidden" :name="`results[${resultId}][parts][${index}][part_name]`"
                            :value="part.is_customer_part ? part.part_name : ''">

                        <input type="hidden" :name="`results[${resultId}][parts][${index}][quantity]`"
                            :value="part.quantity">
                    </div>
                </template>
            </template>

            {{-- Form actions --}}
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('after-inspections.show', $afterInspection) }}"
                    class="inline-flex justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>

                <button type="submit" :disabled="isUploading"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span x-text="isUploading ? 'Uploading files...' : 'Save Changes'"></span>
                </button>
            </div>
        </form>

        {{-- ========================================================= --}}
        {{-- Spare-part modal --}}
        {{-- ========================================================= --}}
        <div x-cloak x-show="partsModalOpen" x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-3 sm:p-6"
            @click.self="closePartsModal()">
            <div x-show="partsModalOpen" x-transition
                class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-xl"
                role="dialog" aria-modal="true" aria-labelledby="parts-modal-title">
                <div class="flex items-start justify-between border-b border-gray-200 px-5 py-4">
                    <div>
                        <h3 id="parts-modal-title" class="text-base font-semibold text-gray-900">Spare Parts</h3>
                        <p class="mt-1 text-sm text-gray-500" x-text="selectedResult()?.name ?? ''"></p>
                    </div>

                    <button type="button" @click="closePartsModal()"
                        class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700"
                        aria-label="Close modal">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto p-5">
                    <template x-if="selectedResult()">
                        <div class="space-y-4">
                            <template x-for="(part, index) in selectedResult().parts" :key="part.key">
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <div class="mb-3 flex items-center justify-between">
                                        <p class="text-sm font-semibold text-gray-800">
                                            Spare Part <span x-text="index + 1"></span>
                                        </p>

                                        <button type="button" @click="removePart(index)"
                                            class="text-xs font-medium text-red-600 hover:text-red-700">
                                            Remove
                                        </button>
                                    </div>

                                    <label class="mb-3 inline-flex cursor-pointer items-center gap-2">
                                        <input type="checkbox" x-model="part.is_customer_part"
                                            @change="switchPartSource(part)"
                                            class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="text-sm font-medium text-gray-700">Customer Spare Part</span>
                                    </label>

                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <template x-if="part.is_customer_part">
                                            <div class="contents">
                                                <div>
                                                    <label class="mb-1 block text-xs font-medium text-gray-600">Customer
                                                        Part Code</label>
                                                    <input type="text" maxlength="50" x-model="part.part_code"
                                                        placeholder="Enter customer part code"
                                                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                                </div>

                                                <div>
                                                    <label class="mb-1 block text-xs font-medium text-gray-600">Customer
                                                        Part Name</label>
                                                    <input type="text" maxlength="150" x-model="part.part_name"
                                                        placeholder="Enter customer part name"
                                                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                                </div>
                                            </div>
                                        </template>

                                        <template x-if="!part.is_customer_part">
                                            <div class="contents">
                                                <div>
                                                    <label class="mb-1 block text-xs font-medium text-gray-600">Company
                                                        Part</label>
                                                    <select x-model="part.part_id" @change="updateCompanyPartLabel(part)"
                                                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                                        <option value="">Select part</option>
                                                        <template x-for="companyPart in parts" :key="companyPart.id">
                                                            <option :value="companyPart.id"
                                                                x-text="`${companyPart.code} - ${companyPart.name}`">
                                                            </option>
                                                        </template>
                                                    </select>
                                                </div>

                                                <div>
                                                    <label
                                                        class="mb-1 block text-xs font-medium text-gray-600">Warehouse</label>
                                                    <select x-model="part.warehouse_id"
                                                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                                        <option value="">Select warehouse</option>
                                                        <template x-for="warehouse in warehouses" :key="warehouse.id">
                                                            <option :value="warehouse.id"
                                                                x-text="`${warehouse.code} - ${warehouse.name}`"></option>
                                                        </template>
                                                    </select>
                                                </div>
                                            </div>
                                        </template>

                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-gray-600">
                                                Quantity <span class="text-red-500">*</span>
                                            </label>
                                            <input type="number" min="0.001" step="0.001" x-model="part.quantity"
                                                placeholder="Enter quantity"
                                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <div x-show="selectedResult().parts.length === 0"
                                class="rounded-lg border border-dashed border-gray-300 px-4 py-8 text-center">
                                <p class="text-sm font-medium text-gray-700">No spare parts added</p>
                                <p class="mt-1 text-xs text-gray-500">Add a spare part if one was used or replaced.</p>
                            </div>

                            <button type="button" @click="addPart()"
                                class="inline-flex items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4" />
                                </svg>
                                Add Another Part
                            </button>
                        </div>
                    </template>
                </div>

                <div class="flex justify-end border-t border-gray-200 px-5 py-4">
                    <button type="button" @click="closePartsModal()"
                        class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Done
                    </button>
                </div>
            </div>
        </div>

        {{-- ========================================================= --}}
        {{-- Attachment modal --}}
        {{-- ========================================================= --}}
        <div x-cloak x-show="attachmentsModalOpen" x-transition.opacity
            class="fixed inset-0 z-[60] flex items-center justify-center bg-gray-900/50 p-3 sm:p-6"
            @click.self="closeAttachmentsModal()">
            <div x-show="attachmentsModalOpen" x-transition
                class="flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-xl bg-white shadow-xl"
                role="dialog" aria-modal="true" aria-labelledby="attachments-modal-title">
                {{-- Attachment modal header --}}
                <div class="flex items-start justify-between border-b border-gray-200 px-5 py-4">
                    <div class="min-w-0">
                        <h3 id="attachments-modal-title" class="text-base font-semibold text-gray-900">
                            Checklist Attachments
                        </h3>
                        <p class="mt-1 truncate text-sm text-gray-500" x-text="selectedResult()?.name ?? ''"></p>
                    </div>

                    <button type="button" @click="closeAttachmentsModal()"
                        class="ml-3 rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700"
                        aria-label="Close attachment modal">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Attachment modal body --}}
                <div class="flex-1 space-y-5 overflow-y-auto p-5">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">
                            Attachment Type
                        </label>

                        <select x-model="attachmentType"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                            <option value="before">Before</option>
                            <option value="during">During</option>
                            <option value="after">After</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    {{-- Drop zone --}}
                    <div class="rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 px-5 py-7 text-center transition"
                        :class="isDragging ? 'border-indigo-500 bg-indigo-50' : 'hover:border-indigo-300'"
                        @dragover.prevent="isDragging = true" @dragleave.prevent="isDragging = false"
                        @drop.prevent="handleAttachmentDrop($event)">
                        <input x-ref="attachmentInput" type="file" multiple accept=".jpg,.jpeg,.png,.webp,.pdf"
                            class="hidden" @change="handleAttachmentSelection($event)">

                        <div
                            class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-white text-indigo-600 shadow-sm">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M12 16V4m0 0L7 9m5-5l5 5M4 16.5v1A2.5 2.5 0 006.5 20h11a2.5 2.5 0 002.5-2.5v-1" />
                            </svg>
                        </div>

                        <p class="mt-3 text-sm font-semibold text-gray-800">
                            Drop files here or
                            <button type="button" @click="$refs.attachmentInput.click()"
                                class="font-semibold text-indigo-600 hover:text-indigo-700">
                                browse files
                            </button>
                        </p>

                        <p class="mt-1 text-xs text-gray-500">
                            JPG, PNG, WEBP, or PDF. Maximum 10 MB per file.
                        </p>
                    </div>

                    {{-- Upload progress --}}
                    <template x-if="uploadingFiles.length > 0">
                        <div class="space-y-3">
                            <h4 class="text-sm font-semibold text-gray-800">Uploading</h4>

                            <template x-for="file in uploadingFiles" :key="file.key">
                                <div class="rounded-lg border border-gray-200 p-3">
                                    <div class="flex items-center justify-between gap-3">
                                        <p class="min-w-0 truncate text-sm font-medium text-gray-700" x-text="file.name">
                                        </p>
                                        <span class="shrink-0 text-xs tabular-nums text-gray-500"
                                            x-text="`${file.progress}%`"></span>
                                    </div>
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100">
                                        <div class="h-full rounded-full bg-indigo-600 transition-all"
                                            :style="`width: ${file.progress}%`"></div>
                                    </div>
                                    <p x-show="file.error" class="mt-1 text-xs text-red-600" x-text="file.error"></p>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Existing and newly uploaded files --}}
                    <div>
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h4 class="text-sm font-semibold text-gray-800">
                                Uploaded Files
                                <span class="ml-1 font-normal text-gray-500"
                                    x-text="`(${selectedResult()?.attachments.length ?? 0})`"></span>
                            </h4>

                            <button type="button" x-show="selectedResult() && selectedResult().attachments.length > 3"
                                @click="showAllAttachments = !showAllAttachments"
                                class="text-xs font-medium text-indigo-600 hover:text-indigo-700"
                                x-text="showAllAttachments ? 'Show less' : 'Show all'"></button>
                        </div>

                        <template x-if="selectedResult() && selectedResult().attachments.length === 0">
                            <div class="rounded-lg border border-dashed border-gray-300 px-4 py-8 text-center">
                                <svg class="mx-auto h-8 w-8 text-gray-300" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M21.44 11.05l-9.19 9.19a6 6 0 01-8.49-8.49l9.19-9.19a4 4 0 015.66 5.66l-9.2 9.19a2 2 0 01-2.82-2.82l8.49-8.48" />
                                </svg>
                                <p class="mt-2 text-sm font-medium text-gray-700">No attachments yet</p>
                                <p class="mt-1 text-xs text-gray-500">Upload photos or documents for this checklist item.
                                </p>
                            </div>
                        </template>

                        <div class="space-y-2">
                            <template x-for="(attachment, index) in visibleAttachments()" :key="attachment.id">
                                <div class="flex items-center gap-3 rounded-lg border border-gray-200 p-3">
                                    {{-- Image thumbnail / file icon --}}
                                    <a :href="attachment.url" target="_blank" rel="noopener noreferrer"
                                        class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-gray-100 text-gray-500">
                                        <template x-if="isImage(attachment)">
                                            <img :src="attachment.url" :alt="attachment.file_name"
                                                class="h-full w-full object-cover">
                                        </template>

                                        <template x-if="!isImage(attachment)">
                                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                                                    d="M7 3.75h7l5 5v11.5A.75.75 0 0118.25 21h-11.5a.75.75 0 01-.75-.75V4.5a.75.75 0 01.75-.75zM14 4v5h5M9 13h6M9 16h6" />
                                            </svg>
                                        </template>
                                    </a>

                                    <div class="min-w-0 flex-1">
                                        <a :href="attachment.url" target="_blank" rel="noopener noreferrer"
                                            class="block truncate text-sm font-medium text-gray-800 hover:text-indigo-600"
                                            x-text="attachment.file_name"></a>

                                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                                            <span x-text="formatFileSize(attachment.file_size)"></span>
                                            <span>·</span>
                                            <span class="rounded bg-gray-100 px-1.5 py-0.5 capitalize"
                                                x-text="attachment.attachment_type"></span>
                                            <span x-show="attachment.is_temporary"
                                                class="rounded bg-amber-50 px-1.5 py-0.5 font-medium text-amber-700">Pending
                                                save</span>
                                        </div>
                                    </div>

                                    <button type="button" @click="deleteAttachment(attachment)"
                                        :disabled="deletingAttachmentId === attachment.id"
                                        class="shrink-0 rounded-lg p-2 text-gray-400 hover:bg-red-50 hover:text-red-600 disabled:opacity-50"
                                        title="Remove attachment" aria-label="Remove attachment">
                                        <svg x-show="deletingAttachmentId !== attachment.id" class="h-4 w-4"
                                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                d="M6 7h12m-10 0V5h8v2m-7 0v12m4-12v12m-7-12l1 13h10l1-13" />
                                        </svg>
                                        <svg x-show="deletingAttachmentId === attachment.id" class="h-4 w-4 animate-spin"
                                            fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10"
                                                stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor"
                                                d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                        </svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <template x-if="attachmentError">
                        <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
                            x-text="attachmentError"></div>
                    </template>
                </div>

                {{-- Attachment modal footer --}}
                <div class="flex items-center justify-between border-t border-gray-200 px-5 py-4">
                    <p class="text-xs text-gray-500">
                        Changes to new uploads are saved when you click Save Changes.
                    </p>

                    <button type="button" @click="closeAttachmentsModal()"
                        class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Done
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function afterInspectionEdit(initialResults, parts, warehouses) {
            return {
                results: initialResults ?? {},
                parts: parts ?? [],
                warehouses: warehouses ?? [],

                // Spare-part modal state
                partsModalOpen: false,
                selectedResultId: null,
                nextKey: 1,

                // Attachment modal state
                attachmentsModalOpen: false,
                attachmentType: 'before',
                isDragging: false,
                showAllAttachments: false,
                attachmentError: '',
                uploadingFiles: [],
                isUploading: false,
                deletingAttachmentId: null,
                uploadSequence: 1,

                selectedResult() {
                    if (!this.selectedResultId) {
                        return null;
                    }

                    return this.results[this.selectedResultId] ?? null;
                },

                closeActiveModal() {
                    if (this.attachmentsModalOpen) {
                        this.closeAttachmentsModal();
                        return;
                    }

                    if (this.partsModalOpen) {
                        this.closePartsModal();
                    }
                },

                // -----------------------------------------------------
                // Spare parts
                // -----------------------------------------------------

                openPartsModal(resultId) {
                    this.selectedResultId = String(resultId);
                    this.partsModalOpen = true;
                },

                closePartsModal() {
                    this.partsModalOpen = false;
                    this.selectedResultId = null;
                },

                addPart() {
                    const result = this.selectedResult();

                    if (!result) return;

                    result.parts.push({
                        key: 'new-' + this.nextKey++,
                        is_customer_part: false,
                        part_id: '',
                        warehouse_id: '',
                        part_code: '',
                        part_name: '',
                        quantity: '',
                        display_code: '',
                        display_name: '',
                        warehouse_name: '',
                    });
                },

                removePart(index) {
                    const result = this.selectedResult();

                    if (!result) return;

                    result.parts.splice(index, 1);
                },

                switchPartSource(part) {
                    if (part.is_customer_part) {
                        part.part_id = '';
                        part.warehouse_id = '';
                        part.display_code = '';
                        part.display_name = '';
                        part.warehouse_name = '';
                    } else {
                        part.part_code = '';
                        part.part_name = '';
                    }
                },

                updateCompanyPartLabel(part) {
                    const selected = this.parts.find(
                        item => item.id === String(part.part_id)
                    );

                    part.display_code = selected?.code ?? '';
                    part.display_name = selected?.name ?? '';
                },

                partLabel(part) {
                    if (part.is_customer_part) {
                        return part.part_name || part.part_code || 'Customer part';
                    }

                    const selected = this.parts.find(
                        item => item.id === String(part.part_id)
                    );

                    if (selected) {
                        return `${selected.code} - ${selected.name}`;
                    }

                    if (part.display_name || part.display_code) {
                        return `${part.display_code} - ${part.display_name}`;
                    }

                    return 'Company part';
                },

                // -----------------------------------------------------
                // Attachments
                // -----------------------------------------------------

                openAttachmentsModal(resultId) {
                    this.selectedResultId = String(resultId);
                    this.attachmentError = '';
                    this.showAllAttachments = false;
                    this.attachmentType = 'before';
                    this.attachmentsModalOpen = true;
                },

                closeAttachmentsModal() {
                    this.attachmentsModalOpen = false;
                    this.attachmentError = '';
                },

                visibleAttachments() {
                    const attachments = this.selectedResult()?.attachments ?? [];

                    return this.showAllAttachments ?
                        attachments :
                        attachments.slice(0, 3);
                },

                isImage(attachment) {
                    return /\.(jpg|jpeg|png|webp)$/i.test(attachment.file_name ?? '');
                },

                formatFileSize(bytes) {
                    const size = Number(bytes ?? 0);

                    if (size < 1024) return `${size} B`;
                    if (size < 1024 * 1024) return `${(size / 1024).toFixed(1)} KB`;

                    return `${(size / (1024 * 1024)).toFixed(1)} MB`;
                },

                handleAttachmentSelection(event) {
                    const files = Array.from(event.target.files ?? []);

                    this.uploadFiles(files);

                    // Allow selecting the same file again later.
                    event.target.value = '';
                },

                handleAttachmentDrop(event) {
                    this.isDragging = false;

                    const files = Array.from(event.dataTransfer?.files ?? []);

                    this.uploadFiles(files);
                },

                uploadFiles(files) {
                    this.attachmentError = '';

                    if (!this.selectedResult()) {
                        this.attachmentError = 'Please select a checklist item first.';
                        return;
                    }

                    files.forEach(file => {
                        const allowed = /\.(jpg|jpeg|png|webp|pdf)$/i.test(file.name);

                        if (!allowed) {
                            this.attachmentError = `${file.name}: unsupported file type.`;
                            return;
                        }

                        if (file.size > 10 * 1024 * 1024) {
                            this.attachmentError = `${file.name}: file size must not exceed 10 MB.`;
                            return;
                        }

                        this.uploadSingleFile(file);
                    });
                },

                uploadSingleFile(file) {
                    const result = this.selectedResult();

                    if (!result) return;

                    const key = 'upload-' + this.uploadSequence++;

                    const uploadItem = {
                        key,
                        name: file.name,
                        progress: 0,
                        error: '',
                    };

                    this.uploadingFiles.push(uploadItem);
                    this.isUploading = true;

                    const formData = new FormData();
                    formData.append('file', file);
                    formData.append('upload_token', result.attachment_token);
                    formData.append('attachment_type', this.attachmentType);

                    const xhr = new XMLHttpRequest();

                    xhr.open('POST', @json(route('after-inspections.attachments.temporary.store')));

                    xhr.setRequestHeader(
                        'X-CSRF-TOKEN',
                        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''
                    );

                    xhr.setRequestHeader('Accept', 'application/json');

                    xhr.upload.addEventListener('progress', event => {
                        if (!event.lengthComputable) return;

                        const progress = Math.round((event.loaded / event.total) * 100);
                        const current = this.uploadingFiles.find(item => item.key === key);

                        if (current) {
                            current.progress = progress;
                        }
                    });

                    xhr.addEventListener('load', () => {
                        const index = this.uploadingFiles.findIndex(item => item.key === key);

                        if (xhr.status >= 200 && xhr.status < 300) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                const attachment = response.attachment;

                                if (!attachment) {
                                    throw new Error('The server response did not contain attachment data.');
                                }

                                const currentResult = this.results[this.selectedResultId];

                                if (currentResult) {
                                    currentResult.attachments.push({
                                        id: attachment.id,
                                        file_name: attachment.file_name,
                                        file_size: attachment.file_size,
                                        attachment_type: attachment.attachment_type,
                                        url: attachment.url,
                                        is_temporary: true,
                                        delete_url: attachment.delete_url,
                                    });
                                }

                                if (index !== -1) {
                                    this.uploadingFiles.splice(index, 1);
                                }
                            } catch (error) {
                                if (index !== -1) {
                                    this.uploadingFiles[index].error = error.message;
                                }

                                this.attachmentError = error.message;
                            }
                        } else {
                            let message = 'Upload failed. Please try again.';

                            try {
                                const response = JSON.parse(xhr.responseText);
                                message = response.message ?? message;

                                if (response.errors) {
                                    message = Object.values(response.errors).flat().join(' ');
                                }
                            } catch (_) {}

                            if (index !== -1) {
                                this.uploadingFiles[index].error = message;
                            }

                            this.attachmentError = message;
                        }

                        this.refreshUploadingState();
                    });

                    xhr.addEventListener('error', () => {
                        const index = this.uploadingFiles.findIndex(item => item.key === key);

                        if (index !== -1) {
                            this.uploadingFiles[index].error = 'Network error. Please try again.';
                        }

                        this.attachmentError = 'Network error while uploading the file.';
                        this.refreshUploadingState();
                    });

                    xhr.addEventListener('abort', () => {
                        const index = this.uploadingFiles.findIndex(item => item.key === key);

                        if (index !== -1) {
                            this.uploadingFiles.splice(index, 1);
                        }

                        this.refreshUploadingState();
                    });

                    xhr.send(formData);
                },

                refreshUploadingState() {
                    this.isUploading = this.uploadingFiles.some(item => !item.error);
                },

                async deleteAttachment(attachment) {
                    if (!confirm(`Remove "${attachment.file_name}"?`)) {
                        return;
                    }

                    this.attachmentError = '';
                    this.deletingAttachmentId = attachment.id;

                    try {
                        const response = await fetch(attachment.delete_url, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute(
                                    'content') ?? '',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                            },
                        });

                        const data = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            throw new Error(data.message ?? 'Unable to delete this attachment.');
                        }

                        const result = this.selectedResult();

                        if (result) {
                            result.attachments = result.attachments.filter(
                                item => String(item.id) !== String(attachment.id)
                            );
                        }
                    } catch (error) {
                        this.attachmentError = error.message;
                    } finally {
                        this.deletingAttachmentId = null;
                    }
                },

                beforeSubmit(event) {
                    if (this.isUploading) {
                        event.preventDefault();
                        alert('Please wait until all file uploads have finished before saving.');
                        return;
                    }

                    const failedUpload = this.uploadingFiles.some(item => item.error);

                    if (failedUpload) {
                        event.preventDefault();
                        alert('One or more files failed to upload. Please remove or retry them before saving.');
                    }
                },
            };
        }
    </script>
@endsection
