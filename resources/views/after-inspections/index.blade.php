@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">
                    After Inspections
                </h1>
                <p class="text-sm text-gray-500 mt-1">
                    Browse and manage vehicle and crane after-inspection records.
                </p>
            </div>

            <a href="{{ route('after-inspections.create') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5
                  rounded-lg bg-indigo-600 text-white text-sm font-medium
                  hover:bg-indigo-700 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                    stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                New After Inspection
            </a>
        </div>

        {{-- Search and Filters --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <form method="GET" action="{{ route('after-inspections.index') }}" class="space-y-4">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">

                    {{-- Search --}}
                    <div class="sm:col-span-2">
                        <label for="search" class="block text-sm font-medium text-gray-700 mb-1">
                            Search
                        </label>

                        <input type="text" name="search" id="search" value="{{ $filters['search'] ?? '' }}"
                            placeholder="After Inspection No., vehicle code or name..."
                            class="w-full rounded-lg border-gray-300 text-sm
            focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    {{-- Status --}}
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">
                            Status
                        </label>

                        <select name="status" id="status"
                            class="w-full rounded-lg border-gray-300 text-sm
            focus:border-indigo-500 focus:ring-indigo-500">

                            <option value="">All Statuses</option>

                            @foreach ([
            'draft' => 'Draft',
            'in_progress' => 'In Progress',
            'submitted' => 'Submitted',
            'returned' => 'Returned',
            'approved' => 'Approved',
        ] as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Date From --}}
                    <div>
                        <label for="date_from" class="block text-sm font-medium text-gray-700 mb-1">
                            Performed From
                        </label>

                        <input type="date" name="date_from" id="date_from" value="{{ $filters['date_from'] ?? '' }}"
                            max="{{ $filters['date_to'] ?? '' }}"
                            class="w-full rounded-lg border-gray-300 text-sm
            focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    {{-- Date To --}}
                    <div>
                        <label for="date_to" class="block text-sm font-medium text-gray-700 mb-1">
                            Performed To
                        </label>

                        <input type="date" name="date_to" id="date_to" value="{{ $filters['date_to'] ?? '' }}"
                            min="{{ $filters['date_from'] ?? '' }}"
                            class="w-full rounded-lg border-gray-300 text-sm
            focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-gray-100">
                    <a href="{{ route('after-inspections.index') }}"
                        class="px-4 py-2 rounded-lg border border-gray-300
                          text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Clear Filters
                    </a>

                    <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2
                               rounded-lg bg-gray-800 text-white text-sm
                               font-medium hover:bg-gray-900">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="m20 20-4-4" />
                        </svg>
                        Search
                    </button>
                </div>
            </form>
        </div>

        {{-- Results Table --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">

            <div
                class="px-4 py-3 border-b border-gray-200 flex flex-col sm:flex-row
                    sm:items-center sm:justify-between gap-2">
                <h2 class="font-semibold text-gray-800">
                    After Inspection Records
                </h2>

                <p class="text-sm text-gray-500">
                    {{ $afterInspections->total() }} record(s) found
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">

                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-gray-600 whitespace-nowrap">
                                After Inspection No.
                            </th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-600 whitespace-nowrap">
                                Asset
                            </th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-600 whitespace-nowrap">
                                Performed By
                            </th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-600 whitespace-nowrap">
                                Performed At
                            </th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-600 whitespace-nowrap">
                                Status
                            </th>
                            <th class="px-4 py-3 text-right font-semibold text-gray-600 whitespace-nowrap">
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">

                        @forelse($afterInspections as $record)
                            @php
                                $asset = $record->vehicle ?? $record->crane;

                                $assetCode = $record->vehicle
                                    ? $record->vehicle->vehicle_code ?? ($record->vehicle->code ?? '—')
                                    : $record->crane->crane_code ?? ($record->crane->code ?? '—');

                                $statusStyles = [
                                    'draft' => 'bg-gray-100 text-gray-700',
                                    'in_progress' => 'bg-blue-100 text-blue-700',
                                    'submitted' => 'bg-amber-100 text-amber-700',
                                    'returned' => 'bg-orange-100 text-orange-700',
                                    'approved' => 'bg-green-100 text-green-700',
                                ];

                                $statusLabel = ucfirst(str_replace('_', ' ', $record->status));
                            @endphp

                            <tr class="hover:bg-gray-50 transition">

                                {{-- Record Number --}}
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <a href="{{ route('after-inspections.show', $record) }}"
                                        class="font-semibold text-indigo-600 hover:text-indigo-800">
                                        {{ $record->after_inspection_no ?? '—' }}
                                    </a>
                                </td>

                                {{-- Asset --}}
                                {{-- Asset --}}
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-800">
                                        {{ $record->vehicle?->name ?? 'Unknown Vehicle' }}
                                    </div>

                                    <div class="text-xs text-gray-500 mt-0.5">
                                        Vehicle · {{ $record->vehicle?->vehicle_code ?? '—' }}

                                        @if ($record->vehicle?->registration_number)
                                            · {{ $record->vehicle->registration_number }}
                                        @endif
                                    </div>
                                </td>

                                {{-- Performer --}}
                                <td class="px-4 py-3 whitespace-nowrap text-gray-700">
                                    {{ $record->performer?->name ?? '—' }}
                                </td>

                                {{-- Date --}}
                                <td class="px-4 py-3 whitespace-nowrap text-gray-600">
                                    {{ $record->performed_at?->format('d M Y, h:i A') ?? '—' }}
                                </td>

                                {{-- Status --}}
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center px-2.5 py-1
                                             rounded-full text-xs font-medium
                                             {{ $statusStyles[$record->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>

                                {{-- Actions --}}
                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center justify-end gap-3">

                                        <a href="{{ route('after-inspections.show', $record) }}"
                                            class="text-gray-600 hover:text-indigo-600 font-medium">
                                            View
                                        </a>

                                        @if ($record->isEditable())
                                            <a href="{{ route('after-inspections.edit', $record) }}"
                                                class="text-indigo-600 hover:text-indigo-800 font-medium">
                                                Edit
                                            </a>
                                        @endif

                                    </div>
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center">
                                    <div class="flex flex-col items-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-gray-300 mb-3"
                                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M9 12h6m-6 4h6M9 8h6m5 12H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h11l5 5v10a1 1 0 0 1-1 1Z" />
                                        </svg>

                                        <p class="font-medium text-gray-700">
                                            No After Inspection records found
                                        </p>

                                        <p class="text-sm text-gray-500 mt-1">
                                            Try changing your search or filter criteria.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if ($afterInspections->hasPages())
                <div class="px-4 py-3 border-t border-gray-200">
                    {{ $afterInspections->links() }}
                </div>
            @endif

        </div>
    </div>
@endsection
