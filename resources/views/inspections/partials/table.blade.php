<div class="min-w-full">

    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th
                    class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                    Inspection No.
                </th>

                <th
                    class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                    Asset
                </th>

                <th
                    class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                    Inspection Date
                </th>

                <th
                    class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                    Reading
                </th>

                @if ($isCranePage)
                    <th
                        class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Inspection Type
                    </th>
                @endif

                <th
                    class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                    Inspector
                </th>

                <th
                    class="whitespace-nowrap px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                    Checklist
                </th>

                <th
                    class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                    Status
                </th>

                <th
                    class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                    Actions
                </th>
            </tr>
        </thead>

        <tbody class="divide-y divide-gray-200 bg-white">
            @forelse($inspections as $inspection)

                @php
                    $statusValue = $inspection->status->value;

                    $statusClasses = match ($statusValue) {
                        'draft' => 'bg-gray-100 text-gray-700',
                        'submitted' => 'bg-blue-100 text-blue-700',
                        'returned' => 'bg-orange-100 text-orange-700',
                        'accepted' => 'bg-green-100 text-green-700',
                        'maintenance_required' => 'bg-amber-100 text-amber-800',
                        default => 'bg-gray-100 text-gray-700',
                    };

                    $isVehicle = $inspection->isVehicleInspection();
                    $isCrane = $inspection->isCraneInspection();
                @endphp

                <tr class="transition hover:bg-gray-50">

                    {{-- Inspection Number --}}
                    <td class="whitespace-nowrap px-4 py-4">
                        <a href="{{ route('inspections.show', $inspection) }}"
                            class="font-semibold text-blue-700 hover:text-blue-900">
                            {{ $inspection->inspection_no }}
                        </a>
                    </td>

                    {{-- Asset Information --}}
                    <td class="min-w-[190px] px-4 py-4">
                        @if ($isVehicle)
                            <div class="flex flex-col">
                                <span
                                    class="mb-1 inline-flex w-fit rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700">
                                    Vehicle
                                </span>

                                <span class="font-medium text-gray-900">
                                    {{ $inspection->vehicle?->vehicle_code ?? '—' }}
                                </span>

                                <span class="mt-0.5 text-xs text-gray-500">
                                    {{ $inspection->vehicle?->name ?? 'Vehicle unavailable' }}
                                </span>

                                @if ($inspection->vehicle?->registration_number)
                                    <span class="mt-0.5 text-xs text-gray-400">
                                        {{ $inspection->vehicle->registration_number }}
                                    </span>
                                @endif
                            </div>
                        @elseif($isCrane)
                            <div class="flex flex-col">
                                <span
                                    class="mb-1 inline-flex w-fit rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">
                                    Crane
                                </span>

                                <span class="font-medium text-gray-900">
                                    {{ $inspection->crane?->crane_code ?? '—' }}
                                </span>

                                <span class="mt-0.5 text-xs text-gray-500">
                                    {{ $inspection->crane?->crane_name ?? 'Crane unavailable' }}
                                </span>

                                @if ($inspection->crane?->crane_type)
                                    <span class="mt-0.5 text-xs text-gray-400">
                                        {{ $inspection->crane->crane_type }}
                                    </span>
                                @endif
                            </div>
                        @else
                            <span class="text-sm text-gray-500">
                                Unknown asset
                            </span>
                        @endif
                    </td>

                    {{-- Inspection Date --}}
                    <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-600">
                        {{ $inspection->inspection_date?->format('d M Y') ?? '—' }}
                    </td>

                    {{-- Asset Reading --}}
                    <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-600">
                        @if ($isVehicle)
                            {{ $inspection->current_kilometers !== null ? number_format($inspection->current_kilometers) . ' km' : '—' }}
                        @else
                            <span class="text-gray-400">—</span>
                        @endif
                    </td>

                    {{-- Inspection Type --}}
                    @if ($isCranePage)
                        <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-600">
                            {{ $inspection->inspection_type?->label() ?? '—' }}
                        </td>
                    @endif

                    {{-- Inspector --}}
                    <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-600">
                        {{ $inspection->inspector?->name ?? '—' }}
                    </td>

                    {{-- Checklist Results Count --}}
                    <td class="whitespace-nowrap px-4 py-4 text-center">
                        <span
                            class="inline-flex min-w-8 items-center justify-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">
                            {{ $inspection->checklist_results_count ?? 0 }}
                        </span>
                    </td>

                    {{-- Status --}}
                    <td class="whitespace-nowrap px-4 py-4">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">
                            {{ $inspection->status->label() }}
                        </span>
                    </td>

                    {{-- Actions --}}
                    <td class="whitespace-nowrap px-4 py-4 text-right">
                        <div class="flex items-center justify-end gap-2">

                            @can('view', $inspection)
                                <a href="{{ route('inspections.show', $inspection) }}" title="View inspection"
                                    class="rounded-lg p-2 text-gray-500 transition hover:bg-blue-50 hover:text-blue-700">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </a>
                            @endcan

                            @can('update', $inspection)
                                <a href="{{ route('inspections.edit', $inspection) }}" title="Edit inspection"
                                    class="rounded-lg p-2 text-gray-500 transition hover:bg-amber-50 hover:text-amber-700">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m16.5 3.5 4 4L8 20H4v-4L16.5 3.5Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.5 5.5 4 4" />
                                    </svg>
                                </a>
                            @endcan

                            @can('delete', $inspection)
                                <form method="POST" action="{{ route('inspections.destroy', $inspection) }}"
                                    onsubmit="return confirm('Are you sure you want to delete this inspection?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" title="Delete inspection"
                                        class="rounded-lg p-2 text-gray-500 transition hover:bg-red-50 hover:text-red-700">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3" />
                                        </svg>
                                    </button>
                                </form>
                            @endcan

                        </div>
                    </td>
                </tr>

            @empty
                <tr>
                    <td colspan="{{ $isCranePage ? 9 : 8 }}" class="px-6 py-12 text-center">
                        <div
                            class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 5a2 2 0 012-2h2a2 2 0 012 2v2H9V5z" />
                            </svg>
                        </div>

                        <p class="mt-3 text-sm font-semibold text-gray-700">
                            No inspections found
                        </p>

                        <p class="mt-1 text-sm text-gray-500">
                            Try changing your search or filter criteria.
                        </p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Pagination --}}
    @if ($inspections->hasPages())
        <div class="border-t border-gray-200 px-4 py-4 sm:px-6">
            {{ $inspections->links() }}
        </div>
    @endif

</div>
