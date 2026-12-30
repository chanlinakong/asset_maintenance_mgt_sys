<div class="space-y-6">

    {{-- Summary cards --}}
    <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 sm:p-6 xl:grid-cols-4">

        {{-- Total Parts --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-500">
                    Total Parts
                </p>

                <div class="rounded-lg bg-blue-50 p-2 text-blue-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M20 7.5 12 12m0 0L4 7.5M12 12v9m8-13.5-8-4.5-8 4.5v9l8 4.5 8-4.5v-9Z" />
                    </svg>
                </div>
            </div>

            <p class="mt-3 text-2xl font-semibold text-gray-900">
                {{ number_format((int) $summary->total_parts) }}
            </p>

            <p class="mt-1 text-xs text-gray-500">
                Total stock-tracked spare-part types
            </p>
        </div>

        {{-- Parts In Stock --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-500">
                    Parts In Stock
                </p>

                <div class="rounded-lg bg-emerald-50 p-2 text-emerald-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
            </div>

            <p class="mt-3 text-2xl font-semibold text-gray-900">
                {{ number_format((int) $summary->parts_in_stock) }}
            </p>

            <p class="mt-1 text-xs text-gray-500">
                Different parts with available stock
            </p>
        </div>

        {{-- Out Of Stock --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-500">
                    Out of Stock
                </p>

                <div class="rounded-lg bg-gray-100 p-2 text-gray-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 9 6 6m0-6-6 6" />
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
            </div>

            <p class="mt-3 text-2xl font-semibold text-gray-900">
                {{ number_format((int) $summary->parts_out_of_stock) }}
            </p>

            <p class="mt-1 text-xs text-gray-500">
                Different parts with no available stock
            </p>
        </div>

        {{-- Total Inventory Value --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-500">
                    Total Inventory Value
                </p>

                <div class="rounded-lg bg-indigo-50 p-2 text-indigo-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.7">
                        <circle cx="12" cy="12" r="9" />
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M15 8.5c-.7-.6-1.7-1-3-1-1.7 0-3 .9-3 2.2s1.3 2.1 3 2.3 3 1 3 2.3-1.3 2.2-3 2.2c-1.3 0-2.3-.4-3-1" />
                        <path stroke-linecap="round" d="M12 6v12" />
                    </svg>
                </div>
            </div>

            <p class="mt-3 text-2xl font-semibold text-gray-900">
                ${{ number_format((float) $summary->total_value, 2) }}
            </p>

            <p class="mt-1 text-xs text-gray-500">
                Based on remaining FIFO layer costs
            </p>
        </div>

    </div>

    {{-- Stock table --}}
    <div>

        {{-- Table heading --}}
        <div
            class="flex flex-col gap-2 border-y border-gray-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h3 class="text-base font-semibold text-gray-800">
                    Stock by Spare Part
                </h3>

                <p class="mt-1 text-sm text-gray-500">
                    Showing {{ $stocks->firstItem() ?? 0 }}–{{ $stocks->lastItem() ?? 0 }}
                    of {{ number_format($stocks->total()) }} matching spare parts
                </p>
            </div>
        </div>

        {{-- Responsive table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Spare Part
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Category
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Quantity
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Average Cost
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Stock Value
                        </th>

                        <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Status
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">

                    @forelse ($stocks as $part)
                        @php
                            $isInStock = (float) $part->total_quantity > 0;
                        @endphp

                        <tr class="transition-colors hover:bg-gray-50">

                            {{-- Part --}}
                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="text-sm font-medium text-gray-900">
                                    {{ $part->name }}
                                </div>

                                <div class="mt-1 text-xs text-gray-500">
                                    {{ $part->barcode ?: 'No barcode' }}
                                </div>
                            </td>

                            {{-- Category --}}
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                {{ $part->category?->name ?? '—' }}
                            </td>

                            {{-- Quantity --}}
                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-medium text-gray-900">
                                {{ number_format((float) $part->total_quantity, 3) }}

                                <span class="text-xs font-normal text-gray-500">
                                    {{ $part->partUnit?->name ?? '' }}
                                </span>
                            </td>

                            {{-- Average Cost --}}
                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm text-gray-700">
                                ${{ number_format((float) $part->average_unit_cost, 2) }}
                            </td>

                            {{-- Stock Value --}}
                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-semibold text-gray-900">
                                ${{ number_format((float) $part->stock_value, 2) }}
                            </td>

                            {{-- Status --}}
                            <td class="whitespace-nowrap px-5 py-4 text-center">
                                @if ($isInStock)
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                        In Stock
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-gray-400"></span>
                                        Out of Stock
                                    </span>
                                @endif
                            </td>

                        </tr>

                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">

                                <div class="flex flex-col items-center">
                                    <div class="rounded-full bg-gray-100 p-3 text-gray-400">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m21 8-9 5-9-5m18 0-9-5-9 5m18 0v8l-9 5-9-5V8m9 5v8" />
                                        </svg>
                                    </div>

                                    <p class="mt-3 text-sm font-medium text-gray-700">
                                        No spare parts found
                                    </p>

                                    <p class="mt-1 text-sm text-gray-500">
                                        Try changing your search or filters.
                                    </p>
                                </div>

                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($stocks->hasPages())
            <div class="border-t border-gray-200 px-4 py-4 sm:px-6">
                @include('vendors.pagination.custom', [
                    'paginator' => $stocks,
                ])
            </div>
        @endif

    </div>

</div>
