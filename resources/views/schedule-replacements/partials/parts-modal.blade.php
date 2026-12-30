{{-- SPARE PARTS MODAL --}}

<div x-cloak x-show="partsModalOpen" x-transition.opacity
    class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4" @click.self="closePartsModal()">
    <div x-show="partsModalOpen" x-transition @click.stop
        class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-xl">

        {{-- Modal Header --}}
        <div class="flex items-start justify-between border-b border-gray-200 px-5 py-4">

            <div>
                <h2 class="text-lg font-semibold text-gray-900">
                    Select Spare Parts
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Checklist item:
                    <span class="font-medium text-gray-800" x-text="selectedResult()?.name ?? ''"></span>
                </p>
            </div>

            <button type="button" @click="closePartsModal()"
                class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700" aria-label="Close modal">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

        </div>


        {{-- Modal Body --}}
        <div class="flex-1 space-y-6 overflow-y-auto p-5">

            {{-- Part Source --}}
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700">
                    Part Source
                </label>

                <div class="flex flex-wrap gap-2">

                    <button type="button"
                        @click="
                newPart.is_customer_part = false;
                togglePartSource();
            "
                        :class="!newPart.is_customer_part ?
                            'border-indigo-600 bg-indigo-50 text-indigo-700' :
                            'border-gray-300 bg-white text-gray-600'"
                        class="rounded-lg border px-4 py-2 text-sm font-medium">
                        Company-supplied
                    </button>

                    <button type="button"
                        @click="
                newPart.is_customer_part = true;
                togglePartSource();
            "
                        :class="newPart.is_customer_part ?
                            'border-indigo-600 bg-indigo-50 text-indigo-700' :
                            'border-gray-300 bg-white text-gray-600'"
                        class="rounded-lg border px-4 py-2 text-sm font-medium">
                        Customer-supplied
                    </button>

                </div>
            </div>


            {{-- Company Part Fields --}}
            <div x-show="!newPart.is_customer_part" x-transition class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                <div class="sm:col-span-2">
                    <label for="replacement_part_id" class="mb-1.5 block text-sm font-medium text-gray-700">
                        Spare Part
                        <span class="text-red-500">*</span>
                    </label>

                    <select id="replacement_part_id" x-model="newPart.part_id" @change="updateNewCompanyPart()"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select a spare part</option>

                        <template x-for="part in availableParts" :key="part.id">
                            <option :value="String(part.id)" x-text="`${part.code} — ${part.name}`"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700">
                        Part Code
                    </label>

                    <input type="text" :value="newPart.part_code" readonly
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-600">
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700">
                        Part Name
                    </label>

                    <input type="text" :value="newPart.part_name" readonly
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-600">
                </div>

                <div class="sm:col-span-2">
                    <label for="replacement_warehouse_id" class="mb-1.5 block text-sm font-medium text-gray-700">
                        Warehouse
                        <span class="text-red-500">*</span>
                    </label>

                    <select id="replacement_warehouse_id" x-model="newPart.warehouse_id"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select a warehouse</option>

                        <template x-for="warehouse in warehouses" :key="warehouse.id">
                            <option :value="String(warehouse.id)" x-text="warehouse.name"></option>
                        </template>
                    </select>
                </div>

            </div>


            {{-- Customer Part Fields --}}
            <div x-show="newPart.is_customer_part" x-transition class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                <div>
                    <label for="customer_part_code" class="mb-1.5 block text-sm font-medium text-gray-700">
                        Part Code
                        <span class="text-red-500">*</span>
                    </label>

                    <input id="customer_part_code" type="text" x-model="newPart.part_code"
                        placeholder="Enter customer part code"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label for="customer_part_name" class="mb-1.5 block text-sm font-medium text-gray-700">
                        Part Name
                        <span class="text-red-500">*</span>
                    </label>

                    <input id="customer_part_name" type="text" x-model="newPart.part_name"
                        placeholder="Enter customer part name"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <p class="text-xs text-gray-500 sm:col-span-2">
                    Customer-supplied parts are recorded for maintenance
                    history and will not deduct company warehouse stock.
                </p>

            </div>


            {{-- Quantity --}}
            <div>
                <label for="replacement_part_quantity" class="mb-1.5 block text-sm font-medium text-gray-700">
                    Quantity
                    <span class="text-red-500">*</span>
                </label>

                <input id="replacement_part_quantity" type="number" min="0.001" step="0.001"
                    x-model="newPart.quantity" placeholder="Enter quantity"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:max-w-xs">
            </div>


            {{-- Validation Error --}}
            <div x-show="partError" x-transition
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" x-text="partError">
            </div>


            {{-- Add Part Button --}}
            <div class="flex justify-end">
                <button type="button" @click="addPart()"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>

                    Add Part
                </button>
            </div>


            {{-- Selected Parts --}}
            <div class="border-t border-gray-200 pt-5">

                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900">
                        Selected Parts
                    </h3>

                    <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700"
                        x-text="`${selectedResult()?.parts?.length ?? 0} selected`"></span>
                </div>

                <div x-show="(selectedResult()?.parts.length ?? 0) === 0"
                    class="rounded-lg border border-dashed border-gray-300 px-4 py-8 text-center">
                    <p class="text-sm text-gray-500">
                        No spare parts added to this checklist item yet.
                    </p>
                </div>

                <div x-show="(selectedResult()?.parts.length ?? 0) > 0"
                    class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200">

                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2.5 text-left text-xs font-semibold uppercase text-gray-500">
                                    Part
                                </th>

                                <th class="px-3 py-2.5 text-left text-xs font-semibold uppercase text-gray-500">
                                    Source
                                </th>

                                <th class="px-3 py-2.5 text-right text-xs font-semibold uppercase text-gray-500">
                                    Quantity
                                </th>

                                <th class="px-3 py-2.5 text-right text-xs font-semibold uppercase text-gray-500">
                                    Action
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200 bg-white">

                            <template x-for="(part, index) in (selectedResult()?.parts ?? [])"
                                :key="part.key ?? index">
                                <tr>
                                    <td class="px-3 py-3">
                                        <p class="text-sm font-medium text-gray-900" x-text="part.part_name"></p>

                                        <p class="mt-0.5 text-xs text-gray-500" x-text="part.part_code"></p>

                                        <p x-show="!part.is_customer_part && part.warehouse_name"
                                            class="mt-1 text-xs text-gray-500"
                                            x-text="`Warehouse: ${part.warehouse_name}`"></p>
                                    </td>

                                    <td class="px-3 py-3">
                                        <span class="inline-flex rounded-full px-2 py-1 text-xs font-medium"
                                            :class="part.is_customer_part ?
                                                'bg-amber-50 text-amber-700' :
                                                'bg-blue-50 text-blue-700'"
                                            x-text="part.is_customer_part
                                                ? 'Customer'
                                                : 'Company'"></span>
                                    </td>

                                    <td class="px-3 py-3 text-right text-sm text-gray-700" x-text="part.quantity">
                                    </td>

                                    <td class="px-3 py-3 text-right">
                                        <button type="button" @click="removePart(index)"
                                            class="rounded-md px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50">
                                            Remove
                                        </button>
                                    </td>
                                </tr>
                            </template>

                        </tbody>
                    </table>
                </div>

            </div>

        </div>


        {{-- Modal Footer --}}
        <div class="flex justify-end border-t border-gray-200 bg-gray-50 px-5 py-4">

            <button type="button" @click="closePartsModal()"
                class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Done
            </button>

        </div>

    </div>
</div>

{{-- HIDDEN INPUTS: SERIALIZE PARTS FOR LARAVEL --}}
{{-- Keep outside x-show so inputs remain submitted --}}

<template x-for="(result, resultKey) in results" :key="resultKey">
    <template x-for="(part, index) in result.parts" :key="part.key ?? index">
        <div>

            <input type="hidden" :name="`results[${resultKey}][parts][${index}][id]`" :value="part.id ?? ''">

            <input type="hidden" :name="`results[${resultKey}][parts][${index}][is_customer_part]`"
                :value="part.is_customer_part ? 1 : 0">

            <input type="hidden" :name="`results[${resultKey}][parts][${index}][part_id]`"
                :value="part.is_customer_part ? '' : (part.part_id ?? '')">

            <input type="hidden" :name="`results[${resultKey}][parts][${index}][warehouse_id]`"
                :value="part.is_customer_part ? '' : (part.warehouse_id ?? '')">

            <input type="hidden" :name="`results[${resultKey}][parts][${index}][part_code]`"
                :value="part.part_code ?? ''">

            <input type="hidden" :name="`results[${resultKey}][parts][${index}][part_name]`"
                :value="part.part_name ?? ''">

            <input type="hidden" :name="`results[${resultKey}][parts][${index}][quantity]`"
                :value="part.quantity ?? ''">

        </div>
    </template>
</template>
