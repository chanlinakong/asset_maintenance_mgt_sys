<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

    {{-- TABLE --}}
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">

            <thead class="bg-gray-50">
                <tr>
                    <th scope="col"
                        class="whitespace-nowrap px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Crane
                    </th>

                    <th scope="col"
                        class="min-w-[180px] px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Maintenance
                    </th>

                    <th scope="col"
                        class="whitespace-nowrap px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Type
                    </th>

                    <th scope="col"
                        class="whitespace-nowrap px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Status
                    </th>

                    <th scope="col"
                        class="whitespace-nowrap px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Reported Date
                    </th>

                    <th scope="col"
                        class="whitespace-nowrap px-5 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Total Cost
                    </th>

                    <th scope="col"
                        class="whitespace-nowrap px-5 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Actions
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100 bg-white">

                @forelse ($maintenanceRecords as $maintenance)
                    @php
                        $crane = $maintenance->crane;

                        $type = $maintenance->type?->value ?? 'unknown';
                        $status = $maintenance->status?->value ?? 'unknown';

                        $typeLabel = str($type)->replace('_', ' ')->title();

                        $statusLabel = str($status)->replace('_', ' ')->title();

                        $statusClasses = match ($status) {
                            'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                            'in_progress' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
                            'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                            'cancelled' => 'bg-red-50 text-red-700 ring-red-600/20',
                            default => 'bg-gray-50 text-gray-600 ring-gray-500/20',
                        };

                        $typeClasses = match ($type) {
                            'preventive' => 'bg-purple-50 text-purple-700',
                            'corrective' => 'bg-orange-50 text-orange-700',
                            'inspection' => 'bg-cyan-50 text-cyan-700',
                            default => 'bg-gray-100 text-gray-700',
                        };

                        // Prefer the service-calculated stored total.
                        // Fall back to calculating from the available components.
                        $partsTotal = $maintenance->maintenanceParts->sum(
                            fn($part) => (float) ($part->total_cost ?? 0),
                        );

                        $totalCost =
                            $maintenance->cost !== null
                                ? (float) $maintenance->cost
                                : $partsTotal +
                                    (float) ($maintenance->labor_cost ?? 0) +
                                    (float) ($maintenance->other_cost ?? 0);

                        $canEdit = !in_array($status, ['completed', 'cancelled'], true);
                    @endphp

                    <tr class="transition-colors hover:bg-gray-50/80">

                        {{-- CRANE --}}
                        <td class="whitespace-nowrap px-5 py-4">
                            <div class="flex items-center gap-3">

                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="1.7">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6M5 8h14M12 3v5" />
                                    </svg>
                                </div>

                                <div class="min-w-0">
                                    <div class="font-semibold text-gray-900">
                                        {{ $crane?->crane_code ?? 'N/A' }}
                                    </div>

                                    <div class="mt-0.5 max-w-[180px] truncate text-xs text-gray-500">
                                        {{ $crane?->crane_name ?? 'Crane not available' }}
                                    </div>

                                    @if ($crane?->crane_type)
                                        <div class="mt-1 text-xs text-gray-400">
                                            {{ $crane->crane_type }}
                                        </div>
                                    @endif
                                </div>

                            </div>
                        </td>

                        {{-- MAINTENANCE --}}
                        <td class="px-5 py-4">
                            <a href="{{ route('crane-maintenance.show', $maintenance) }}"
                                class="font-medium text-gray-900 transition-colors hover:text-blue-600">
                                {{ $maintenance->title }}
                            </a>

                            <div class="mt-1 text-xs text-gray-400">
                                Record #{{ $maintenance->id }}
                            </div>
                        </td>

                        {{-- TYPE --}}
                        <td class="whitespace-nowrap px-5 py-4">
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $typeClasses }}">
                                {{ $typeLabel }}
                            </span>
                        </td>

                        {{-- STATUS --}}
                        <td class="whitespace-nowrap px-5 py-4">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClasses }}">
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                {{ $statusLabel }}
                            </span>
                        </td>

                        {{-- REPORTED DATE --}}
                        <td class="whitespace-nowrap px-5 py-4">
                            <div class="font-medium text-gray-700">
                                {{ $maintenance->reported_at?->format('d M Y') ?? 'N/A' }}
                            </div>

                            @if ($maintenance->reported_at)
                                <div class="mt-0.5 text-xs text-gray-400">
                                    {{ $maintenance->reported_at->format('H:i') }}
                                </div>
                            @endif
                        </td>

                        {{-- COST --}}
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <span class="font-semibold tabular-nums text-gray-900">
                                ${{ number_format($totalCost, 2) }}
                            </span>
                        </td>

                        {{-- ACTIONS --}}
                        <td class="whitespace-nowrap px-5 py-4">
                            <div class="flex items-center justify-end gap-1.5">

                                {{-- VIEW --}}
                                <a href="{{ route('crane-maintenance.show', $maintenance) }}" target="top"
                                    title="View maintenance" aria-label="View maintenance"
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-gray-500 transition-colors hover:bg-blue-50 hover:text-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500">

                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4.5 w-4.5" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </a>

                                {{-- EDIT --}}
                                @if ($canEdit)
                                    <a href="{{ route('crane-maintenance.edit', $maintenance) }}" target="top"
                                        title="Edit maintenance" aria-label="Edit maintenance"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-gray-500 transition-colors hover:bg-amber-50 hover:text-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-500">

                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m16.862 4.487 2.651 2.651M4 20l4.5-.9L19.5 8.1a2.121 2.121 0 0 0-3-3L5.5 16.1 4 20Z" />
                                        </svg>
                                    </a>
                                @endif

                                {{-- DELETE --}}
                                @if (auth()->user()?->role?->value === 'admin')
                                    <form method="POST"
                                        action="{{ route('crane-maintenance.destroy', $maintenance) }}"
                                        onsubmit="return confirm('Are you sure you want to delete this maintenance record?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" title="Delete maintenance"
                                            aria-label="Delete maintenance"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-gray-500 transition-colors hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-red-500">

                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24"
                                                fill="none" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3" />
                                            </svg>
                                        </button>
                                    </form>
                                @endif

                            </div>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="7" class="px-6 py-16 text-center">

                            <div
                                class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6" />
                                </svg>
                            </div>

                            <h3 class="mt-4 text-sm font-semibold text-gray-900">
                                No crane maintenance records found
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                Try adjusting your filters or create a new maintenance record.
                            </p>

                        </td>
                    </tr>
                @endforelse

            </tbody>
        </table>
    </div>

    {{-- PAGINATION --}}
    @if ($maintenanceRecords->hasPages())
        <div class="border-t border-gray-200 bg-white px-4 py-3 sm:px-6">
            {{ $maintenanceRecords->links('vendors.pagination.custom') }}
        </div>
    @endif

</div>
