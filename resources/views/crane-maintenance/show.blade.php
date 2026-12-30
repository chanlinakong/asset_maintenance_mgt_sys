@extends('layouts.app')

@section('content')
    @php
        $statusValue = $maintenance->status instanceof \BackedEnum ? $maintenance->status->value : $maintenance->status;

        $typeValue = $maintenance->type instanceof \BackedEnum ? $maintenance->type->value : $maintenance->type;

        $statusStyles = [
            'pending' => 'bg-amber-100 text-amber-800',
            'in_progress' => 'bg-blue-100 text-blue-800',
            'completed' => 'bg-green-100 text-green-800',
            'cancelled' => 'bg-gray-100 text-gray-700',
        ];

        $statusClass = $statusStyles[$statusValue] ?? 'bg-gray-100 text-gray-700';

        $partsCost = (float) ($maintenance->parts_cost ?? 0);
        $laborCost = (float) ($maintenance->labor_cost ?? 0);
        $otherCost = (float) ($maintenance->other_cost ?? 0);
        $totalCost = (float) ($maintenance->cost ?? $partsCost + $laborCost + $otherCost);
    @endphp

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        {{-- HEADER --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-semibold text-gray-900">
                        Crane Maintenance Details
                    </h1>

                    <span
                        class="inline-flex items-center rounded-full px-3 py-1
                                 text-xs font-semibold {{ $statusClass }}">
                        {{ str($statusValue)->replace('_', ' ')->title() }}
                    </span>
                </div>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $maintenance->title }}
                </p>

                <p class="mt-1 text-xs text-gray-400">
                    Maintenance record #{{ $maintenance->id }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('crane-maintenance.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-lg
                           border border-gray-300 bg-white px-4 py-2 text-sm
                           font-medium text-gray-700 transition hover:bg-gray-50">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>

                    Back
                </a>

                @if ($canUpdate)
                    <a href="{{ route('crane-maintenance.edit', $maintenance) }}"
                        class="inline-flex items-center justify-center gap-2 rounded-lg
                               bg-gray-900 px-4 py-2 text-sm font-medium text-white
                               transition hover:bg-gray-700">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-5m-1.414-9.414a2 2 0 0 1 2.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>

                        Edit Maintenance
                    </a>
                @endif
            </div>
        </div>

        {{-- MAINTENANCE SUMMARY --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Maintenance Type
                </p>

                <p class="mt-2 text-lg font-semibold text-gray-900">
                    {{ str($typeValue)->replace('_', ' ')->title() }}
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Reported At
                </p>

                <p class="mt-2 text-lg font-semibold text-gray-900">
                    {{ $maintenance->reported_at?->format('d M Y') ?? '—' }}
                </p>

                <p class="mt-1 text-xs text-gray-500">
                    {{ $maintenance->reported_at?->format('h:i A') ?? '' }}
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Maintenance Visits
                </p>

                <p class="mt-2 text-lg font-semibold text-gray-900">
                    {{ $maintenance->visits->count() }}
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Total Cost
                </p>

                <p class="mt-2 text-lg font-semibold text-gray-900">
                    {{ number_format($totalCost, 2) }}
                </p>
            </div>
        </div>

        {{-- CRANE INFORMATION --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-gray-900">
                    Crane Information
                </h2>

                @if ($maintenance->crane)
                    <a href="{{ route('cranes.show', $maintenance->crane) }}"
                        class="text-sm font-medium text-blue-600 hover:text-blue-800">
                        View Crane
                    </a>
                @endif
            </div>

            <dl class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">

                <div>
                    <dt class="text-xs font-medium text-gray-500">Crane Code</dt>
                    <dd class="mt-1 text-sm font-semibold text-gray-900">
                        {{ $maintenance->crane?->crane_code ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500">Crane Name</dt>
                    <dd class="mt-1 text-sm font-semibold text-gray-900">
                        {{ $maintenance->crane?->crane_name ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500">Crane Type</dt>
                    <dd class="mt-1 text-sm font-semibold text-gray-900">
                        {{ $maintenance->crane?->crane_type ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500">Customer</dt>
                    <dd class="mt-1 text-sm font-semibold text-gray-900">
                        {{ $maintenance->crane?->customer?->name ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500">Manufacturer</dt>
                    <dd class="mt-1 text-sm font-semibold text-gray-900">
                        {{ $maintenance->crane?->manufacturer ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500">Serial Number</dt>
                    <dd class="mt-1 text-sm font-semibold text-gray-900">
                        {{ $maintenance->crane?->serial_number ?? '—' }}
                    </dd>
                </div>

            </dl>
        </div>

        {{-- MAINTENANCE INFORMATION --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-gray-900">
                Maintenance Information
            </h2>

            <dl class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">

                <div>
                    <dt class="text-xs font-medium text-gray-500">
                        Maintenance Title
                    </dt>
                    <dd class="mt-1 text-sm font-medium text-gray-900">
                        {{ $maintenance->title }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500">
                        Service Provider
                    </dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $maintenance->service_provider ?: '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500">
                        Started At
                    </dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $maintenance->started_at?->format('d M Y, h:i A') ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500">
                        Completed At
                    </dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $maintenance->completed_at?->format('d M Y, h:i A') ?? '—' }}
                    </dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-gray-500">
                        Description
                    </dt>
                    <dd class="mt-1 whitespace-pre-line text-sm leading-6 text-gray-700">
                        {{ $maintenance->description ?: 'No description provided.' }}
                    </dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-gray-500">
                        Notes
                    </dt>
                    <dd class="mt-1 whitespace-pre-line text-sm leading-6 text-gray-700">
                        {{ $maintenance->notes ?: 'No additional notes.' }}
                    </dd>
                </div>

            </dl>
        </div>

        {{-- COST BREAKDOWN --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-gray-900">
                Cost Breakdown
            </h2>

            <div class="mt-4 divide-y divide-gray-100">

                <div class="flex items-center justify-between py-3">
                    <span class="text-sm text-gray-600">Parts Cost</span>
                    <span class="text-sm font-medium text-gray-900">
                        {{ number_format($partsCost, 2) }}
                    </span>
                </div>

                <div class="flex items-center justify-between py-3">
                    <span class="text-sm text-gray-600">Labor Cost</span>
                    <span class="text-sm font-medium text-gray-900">
                        {{ number_format($laborCost, 2) }}
                    </span>
                </div>

                <div class="flex items-center justify-between py-3">
                    <span class="text-sm text-gray-600">Other Cost</span>
                    <span class="text-sm font-medium text-gray-900">
                        {{ number_format($otherCost, 2) }}
                    </span>
                </div>

                <div class="flex items-center justify-between py-4">
                    <span class="text-sm font-semibold text-gray-900">
                        Total Cost
                    </span>

                    <span class="text-lg font-bold text-gray-900">
                        {{ number_format($totalCost, 2) }}
                    </span>
                </div>

            </div>
        </div>

        {{-- MAINTENANCE VISITS --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">
                        Maintenance Visits
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Visit records and defects associated with this maintenance.
                    </p>
                </div>

                <span class="text-sm text-gray-500">
                    {{ $maintenance->visits->count() }} visits
                </span>
            </div>

            @forelse ($maintenance->visits as $visit)
                <div class="mt-5 rounded-lg border border-gray-200 p-4">

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h3 class="text-sm font-semibold text-gray-900">
                                Visit #{{ $visit->id }}
                            </h3>

                            <p class="mt-1 text-xs text-gray-500">
                                {{ $visit->created_at?->format('d M Y, h:i A') ?? '—' }}
                            </p>
                        </div>

                        <div class="text-sm text-gray-600">
                            Technician:
                            <span class="font-medium text-gray-900">
                                {{ $visit->technician?->name ?? 'Not assigned' }}
                            </span>
                        </div>
                    </div>

                    {{-- DEFECTS --}}
                    @if ($visit->recordDefects->isNotEmpty())
                        <div class="mt-4 border-t border-gray-100 pt-4">
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                Defects
                            </h4>

                            <div class="mt-3 space-y-3">
                                @foreach ($visit->recordDefects as $recordDefect)
                                    <div class="rounded-lg bg-gray-50 p-3">
                                        <p class="text-sm font-medium text-gray-900">
                                            {{ $recordDefect->assetDefect?->title ?? 'Defect record' }}
                                        </p>

                                        <p class="mt-1 text-xs text-gray-500">
                                            {{ $recordDefect->assetDefect?->defectType?->name ?? 'Uncategorized' }}
                                        </p>

                                        @if ($recordDefect->repairWorks->isNotEmpty())
                                            <div class="mt-3 space-y-2">
                                                <p class="text-xs font-medium text-gray-600">
                                                    Repair Activities
                                                </p>

                                                @foreach ($recordDefect->repairWorks as $repairWork)
                                                    <div class="rounded-md border border-gray-200 bg-white p-3">
                                                        <p class="text-xs font-medium text-gray-700">
                                                            Repair Activity #{{ $repairWork->id }}
                                                        </p>

                                                        <p class="mt-1 text-xs text-gray-500">
                                                            {{ $repairWork->maintenanceParts->count() }}
                                                            part item(s)
                                                        </p>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <p class="mt-4 border-t border-gray-100 pt-4 text-sm text-gray-500">
                            No defects have been recorded for this visit.
                        </p>
                    @endif

                </div>
            @empty
                <div class="mt-5 rounded-lg border border-dashed border-gray-300 py-10 text-center">
                    <p class="text-sm font-medium text-gray-700">
                        No maintenance visits yet
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Visit records will appear here when they are created.
                    </p>
                </div>
            @endforelse
        </div>

    </div>
@endsection
