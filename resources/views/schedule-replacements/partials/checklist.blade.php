@php
    /*
    | Checklist data
    |
    | Create:
    |   Key = schedule_replacement_item_id
    |
    | Edit:
    |   Key = schedule_replacement_result_id
    |
    */

    $displayResults = $isEdit ? $scheduleReplacement->results->sortBy('id') : $checklistItems;

    $hasChecklistItems = $displayResults->isNotEmpty();
@endphp

<div class="rounded-xl border border-gray-200 bg-white shadow-sm">

    {{-- Header --}}
    <div class="border-b border-gray-200 px-5 py-4">

        <h2 class="text-base font-semibold text-gray-900">
            Schedule Replacement Checklist
        </h2>

        <p class="mt-1 text-sm text-gray-500">
            {{ $displayResults->count() }} checklist items.
            Manage tasks and spare parts directly in each row.
        </p>

    </div>

    @if (!$hasChecklistItems)

        <div class="m-5 rounded-lg border border-amber-200 bg-amber-50 p-4">

            <p class="text-sm font-medium text-amber-800">
                No active checklist items found.
            </p>

            <p class="mt-1 text-xs text-amber-700">
                Configure the Schedule Replacement checklist for this vehicle first.
            </p>

        </div>
    @else
        {{-- Checklist table --}}
        <div class="overflow-x-auto">

            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">

                    <tr>

                        <th
                            class="w-12 px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
                            #
                        </th>

                        <th
                            class="min-w-48 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Item
                        </th>

                        <th
                            class="min-w-64 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Part Name / Code
                        </th>

                        <th
                            class="w-28 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Quantity
                        </th>

                        <th
                            class="w-28 px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Completed
                        </th>

                        <th
                            class="min-w-48 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Other
                        </th>

                    </tr>

                </thead>

                <tbody class="divide-y divide-gray-200 bg-white">

                    @foreach ($displayResults as $index => $item)
                        @php
                            /*
                            | Determine result key
                            */

                            $resultKey = $isEdit ? (string) $item->id : (string) $item->id;

                            /*
                            | Item name                   
                            */

                            $itemName = $isEdit ? $item->item_name_snapshot : $item->name;

                            /*
                            | Old submitted data                  
                            */

                            $oldResult = $oldResults[$resultKey] ?? [];

                            $isCompleted = $isEdit
                                ? (bool) $item->is_completed
                                : (bool) ($oldResult['is_completed'] ?? false);

                            $other = $isEdit ? $item->other ?? '' : $oldResult['other'] ?? '';
                        @endphp

                        <tr class="align-middle hover:bg-gray-50">

                            {{-- Number --}}
                            <td class="px-3 py-3 text-center text-sm text-gray-500">
                                {{ $index + 1 }}
                            </td>

                            {{-- Item --}}
                            <td class="px-3 py-3 text-sm font-medium text-gray-900">

                                {{ $itemName }}

                                @if (!$isEdit)
                                    {{-- Checklist item reference for creation --}}
                                    <input type="hidden" name="results[{{ $resultKey }}][item_id]"
                                        value="{{ $item->id }}">
                                @else
                                    {{-- Existing result reference --}}
                                    <input type="hidden" name="results[{{ $resultKey }}][id]"
                                        value="{{ $item->id }}">
                                @endif

                            </td>

                            {{-- Part Name / Code --}}
                            <td class="px-3 py-3">

                                <button type="button" @click="openPartsModal('{{ $resultKey }}')"
                                    class="flex min-h-9 w-full items-center justify-between gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-left text-sm shadow-sm transition hover:border-indigo-400 hover:bg-indigo-50">
                                    <span class="min-w-0 truncate font-medium text-gray-700"
                                        x-text="partSummary('{{ $resultKey }}')"></span>

                                    <svg class="h-4 w-4 shrink-0 text-gray-500" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M8 5h8m-8 4h8m-8 4h5m-9 6h14a2 2 0 002-2V3a2 2 0 00-2-2H6a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                </button>

                                {{-- Hidden spare-part data --}}
                                <template x-for="(part, partIndex) in results['{{ $resultKey }}'].parts"
                                    :key="part.key">
                                    <div>

                                        <input type="hidden"
                                            :name="'results[{{ $resultKey }}][parts][' + partIndex + '][id]'"
                                            :value="part.id ?? ''">

                                        <input type="hidden"
                                            :name="'results[{{ $resultKey }}][parts][' + partIndex + '][is_customer_part]'"
                                            :value="part.is_customer_part ? 1 : 0">

                                        <input type="hidden"
                                            :name="'results[{{ $resultKey }}][parts][' + partIndex + '][part_id]'"
                                            :value="part.is_customer_part ? '' : part.part_id">

                                        <input type="hidden"
                                            :name="'results[{{ $resultKey }}][parts][' + partIndex + '][warehouse_id]'"
                                            :value="part.is_customer_part ? '' : part.warehouse_id">

                                        <input type="hidden"
                                            :name="'results[{{ $resultKey }}][parts][' + partIndex + '][part_code]'"
                                            :value="part.is_customer_part ? part.part_code : ''">

                                        <input type="hidden"
                                            :name="'results[{{ $resultKey }}][parts][' + partIndex + '][part_name]'"
                                            :value="part.is_customer_part ? part.part_name : ''">

                                        <input type="hidden"
                                            :name="'results[{{ $resultKey }}][parts][' + partIndex + '][quantity]'"
                                            :value="part.quantity">

                                    </div>
                                </template>

                            </td>

                            {{-- Quantity --}}
                            <td class="px-3 py-3 text-sm text-gray-700">

                                <template x-if="results['{{ $resultKey }}'].parts.length === 0">
                                    <span class="text-gray-400">-</span>
                                </template>

                                <template x-if="results['{{ $resultKey }}'].parts.length > 0">
                                    <div class="space-y-1">

                                        <template x-for="(part, partIndex) in results['{{ $resultKey }}'].parts"
                                            :key="part.key">
                                            <p class="text-xs tabular-nums">
                                                <span x-text="part.quantity"></span>
                                            </p>
                                        </template>

                                    </div>
                                </template>

                            </td>

                            {{-- Completed --}}
                            <td class="px-3 py-3 text-center">

                                <input type="hidden" name="results[{{ $resultKey }}][is_completed]" value="0">

                                <input type="checkbox" name="results[{{ $resultKey }}][is_completed]" value="1"
                                    x-model="results['{{ $resultKey }}'].is_completed"
                                    class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">

                            </td>

                            {{-- Other --}}
                            <td class="px-3 py-3">

                                <input type="text" name="results[{{ $resultKey }}][other]"
                                    x-model="results['{{ $resultKey }}'].other" maxlength="2000"
                                    placeholder="Other remarks..."
                                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

                            </td>

                        </tr>
                    @endforeach

                </tbody>

            </table>

        </div>

        {{-- Footer note --}}
        <div class="border-t border-gray-200 px-5 py-3">

            <p class="text-xs text-gray-500">
                Click a Part Name / Code field to add or manage spare parts.
                Each checklist item can have multiple spare parts.
                Completion is independent of spare-part selection.
            </p>

        </div>

    @endif

</div>
