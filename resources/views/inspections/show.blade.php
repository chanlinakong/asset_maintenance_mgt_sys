@extends('layouts.app')

@section('title', 'Inspection Details')

@section('content')

    @php
        use App\Enums\InspectionStatus;

        $status = $inspection->status;

        $statusValue = $status instanceof \BackedEnum
            ? $status->value
            : $status;

        $type = $inspection->inspection_type;

        $typeValue = $type instanceof \BackedEnum
            ? $type->value
            : $type;

        $canUpdate = auth()->user()->can('update', $inspection);
        $canSubmit = auth()->user()->can('submit', $inspection);
        $canReview = auth()->user()->can('review', $inspection);
        $canDelete = auth()->user()->can('delete', $inspection);

        $maintenanceFindingCount = $inspection->findings
            ->where('requires_maintenance', true)
            ->count();

        $isDraft = $inspection->status === InspectionStatus::Draft;
        $isSubmitted = $inspection->status === InspectionStatus::Submitted;
        $isReturned = $inspection->status === InspectionStatus::Returned;
        $isAccepted = $inspection->status === InspectionStatus::Accepted;
        $isMaintenanceRequired = $inspection->status === InspectionStatus::MaintenanceRequired;

        $statusDescription = match ($statusValue) {
            'draft' => 'This inspection is being prepared and has not yet been submitted for review.',
            'submitted' => 'This inspection has been submitted and is waiting for administrator review.',
            'returned' => 'This inspection was returned to the inspector for correction.',
            'accepted' => 'This inspection has been reviewed and accepted.',
            'maintenance_required' => 'This inspection requires corrective maintenance.',
            default => 'Inspection status information.',
        };
    @endphp

    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div class="min-w-0">
                <h1 class="text-2xl font-bold text-gray-900">
                    {{ $inspection->inspection_no }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $inspection->vehicle?->vehicle_code ?? '-' }}

                    @if($inspection->vehicle?->name)
                        — {{ $inspection->vehicle->name }}
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">

                @if($canUpdate)
                    <a href="{{ route('inspections.edit', $inspection) }}"
                        class="inline-flex h-10 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-4 text-sm font-medium text-blue-700 transition hover:bg-blue-100">
                        Edit
                    </a>
                @endif

                @if($canDelete)
                    <form method="POST" action="{{ route('inspections.destroy', $inspection) }}"
                        onsubmit="return confirm('Are you sure you want to delete this inspection?')">

                        @csrf
                        @method('DELETE')

                        <button type="submit"
                            class="inline-flex h-10 items-center justify-center rounded-lg bg-red-600 px-4 text-sm font-medium text-white transition hover:bg-red-700">
                            Delete
                        </button>
                    </form>
                @endif

                <a href="{{ route('inspections.index') }}"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-gray-900 px-4 text-sm font-medium text-white transition hover:bg-gray-800">
                    Back
                </a>

            </div>
        </div>

        {{-- Success Message --}}
        @if(session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        {{-- Error Message --}}
        @if(session('error'))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        {{-- Validation Errors --}}
        @if($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-4">

                <p class="font-medium text-red-800">
                    Please correct the following errors:
                </p>

                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-700">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

            </div>
        @endif

        {{-- Inspection Workflow --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">

            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">

                <div>
                    <h2 class="text-lg font-semibold text-gray-900">
                        Inspection Workflow
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Current progress and review status of this inspection.
                    </p>
                </div>

                <span @class([
                    'inline-flex w-fit items-center rounded-full px-3 py-1.5 text-xs font-semibold',
                    'bg-gray-100 text-gray-700' => $statusValue === 'draft',
                    'bg-blue-100 text-blue-700' => $statusValue === 'submitted',
                    'bg-amber-100 text-amber-800' => $statusValue === 'returned',
                    'bg-green-100 text-green-700' => $statusValue === 'accepted',
                    'bg-red-100 text-red-700' => $statusValue === 'maintenance_required',
                ])>
                    {{ str($statusValue)->replace('_', ' ')->title() }}
                </span>

            </div>

            <p class="mt-4 text-sm leading-relaxed text-gray-600">
                {{ $statusDescription }}
            </p>

            <div class="mt-6 flex flex-wrap items-center gap-2">

                @foreach([
                        'draft' => 'Draft',
                        'submitted' => 'Submitted',
                        'returned' => 'Returned',
                        'accepted' => 'Accepted',
                        'maintenance_required' => 'Maintenance Required',
                    ] as $value => $label)

                    @php
                        $isCurrentStep = $statusValue === $value;

                        $isCompletedStep = match ($statusValue) {
                            'submitted' => $value === 'draft',
                            'returned' => in_array($value, ['draft', 'submitted']),
                            'accepted' => in_array($value, ['draft', 'submitted']),
                            'maintenance_required' => in_array($value, ['draft', 'submitted']),
                            default => false,
                        };
                    @endphp

                    @if($value === 'returned' || $value === 'accepted' || $value === 'maintenance_required')
                        @if(!$isCurrentStep)
                            @continue
                        @endif
                    @endif

                    <div @class([
                        'rounded-full px-3 py-2 text-xs font-semibold',
                        'bg-gray-900 text-white' => $isCurrentStep,
                        'bg-green-100 text-green-700' => $isCompletedStep,
                        'bg-gray-100 text-gray-500' => !$isCurrentStep && !$isCompletedStep,
                    ])>
                        {{ $label }}
                    </div>

                    @if(!$loop->last && $value !== 'returned' && $value !== 'accepted' && $value !== 'maintenance_required')
                        <span class="text-gray-300">→</span>
                    @endif

                @endforeach

            </div>

            @if($isReturned)
                <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-4">
                    <p class="text-sm font-semibold text-amber-900">
                        Correction Required
                    </p>
                    <p class="mt-1 text-sm text-amber-800">
                        Please review the administrator's remarks below and update this inspection before resubmitting.
                    </p>
                </div>
            @elseif($isAccepted)
                <div class="mt-5 rounded-lg border border-green-200 bg-green-50 p-4">
                    <p class="text-sm font-semibold text-green-800">
                        Inspection Accepted
                    </p>
                    <p class="mt-1 text-sm text-green-700">
                        No corrective maintenance record was generated by this decision.
                    </p>
                </div>
            @elseif($isMaintenanceRequired)
                <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4">
                    <p class="text-sm font-semibold text-red-800">
                        Corrective Maintenance Required
                    </p>
                    <p class="mt-1 text-sm text-red-700">
                        The administrator approved corrective maintenance for the selected findings.
                    </p>
                </div>
            @endif

            @if($canSubmit)
                <div class="mt-6 flex justify-end border-t border-gray-100 pt-5">
                    <form method="POST" action="{{ route('inspections.submit', $inspection) }}"
                        onsubmit="return confirm('Submit this inspection for administrator review?')">

                        @csrf

                        <button type="submit"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">

                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                            </svg>

                            Submit for Review
                        </button>
                    </form>
                </div>
            @endif

        </section>

        {{-- Inspection Information --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">

            <h2 class="text-lg font-semibold text-gray-900">
                Inspection Information
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                General details recorded during the vehicle inspection.
            </p>

            <div class="mt-6 grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">

                <div>
                    <p class="text-sm text-gray-500">Inspection Number</p>
                    <p class="mt-1 font-semibold text-gray-900">
                        {{ $inspection->inspection_no }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Vehicle</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ $inspection->vehicle?->vehicle_code ?? '-' }}
                        @if($inspection->vehicle?->name)
                            — {{ $inspection->vehicle->name }}
                        @endif
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Registration Number</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ $inspection->vehicle?->registration_number ?: '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Inspection Date</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ $inspection->inspection_date?->format('d M Y') ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Inspection Type</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ $type?->label() ?? str($typeValue)->replace('_', ' ')->title() }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Current Kilometers</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ number_format($inspection->current_kilometers) }} km
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Inspector</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ $inspection->inspector?->name ?? 'Unknown' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Created At</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ $inspection->created_at?->format('d M Y H:i') ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Last Updated</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ $inspection->updated_at?->format('d M Y H:i') ?? '-' }}
                    </p>
                </div>

            </div>

            <div class="mt-6 border-t border-gray-100 pt-5">

                <h3 class="text-sm font-semibold text-gray-900">
                    General Remarks
                </h3>

                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-600">
                    {{ $inspection->remark ?: 'No general remarks provided.' }}
                </p>

            </div>

        </section>


{{-- Inspection Findings --}}
<section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

    {{-- Section Header --}}
    <div class="border-b border-gray-100 px-5 py-5 sm:px-6">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h2 class="text-lg font-semibold tracking-tight text-gray-900">
                    Inspection Findings
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Defects and conditions identified during this inspection.
                </p>
            </div>

            <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-600">
                <svg class="h-3.5 w-3.5 text-gray-400" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7l5 5v11a2 2 0 0 1-2 2Z" />
                </svg>

                {{ $inspection->findings->count() }}
                {{ \Illuminate\Support\Str::plural('finding', $inspection->findings->count()) }}
            </span>

        </div>

    </div>

    {{-- Findings List --}}
    <div class="space-y-4 p-5 sm:p-6">

        @forelse($inspection->findings as $index => $finding)

            @php
                $severity = $finding->severity;

                $severityValue = $severity instanceof \BackedEnum
                    ? $severity->value
                    : $severity;

                $sourceValue = $finding->defect_source;

                $isMaintenanceRequired = $finding->requires_maintenance;

                $sourceLabel = str($sourceValue)->replace('_', ' ')->title();

                $sourceBadge = $finding->assetDefect
                    ? $sourceLabel . ' · Defect #' . $finding->assetDefect->id
                    : $sourceLabel;

                $findingPanelId = 'finding-details-' . $finding->id;
            @endphp

            <article
                x-data="{ expanded: false }"
                class="overflow-hidden rounded-xl border border-gray-200 bg-white transition-all duration-200 hover:border-gray-300"
            >

                {{-- Finding Header / Accordion Trigger --}}
                <button
                    type="button"
                    @click="expanded = !expanded"
                    :aria-expanded="expanded.toString()"
                    aria-controls="{{ $findingPanelId }}"
                    class="group flex w-full items-start justify-between gap-4 p-4 text-left transition-colors duration-200 hover:bg-gray-50/70 sm:p-5"
                >

                    {{-- Finding Information --}}
                    <div class="min-w-0 flex-1">

                        {{-- Finding Type --}}
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">

                            <span class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                                Finding {{ $index + 1 }}
                            </span>

                            <span class="text-gray-300">·</span>

                            <span class="text-xs font-medium text-gray-500">
                                {{ $finding->defectType?->name ?? 'Unknown defect type' }}
                            </span>

                        </div>

                        {{-- Finding Title --}}
                        <h3 class="mt-1.5 break-words text-sm font-semibold leading-6 text-gray-900 transition-colors group-hover:text-indigo-700 sm:text-base">
                            {{ $finding->title ?? 'Pending defect creation' }}
                        </h3>

                        {{-- Finding Status Badges --}}
                        <div class="mt-2.5 flex flex-wrap items-center gap-2">

                            {{-- Severity --}}
                            <span @class([
                                'inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold',
                                'bg-emerald-50 text-emerald-700' => $severityValue === 'low',
                                'bg-amber-50 text-amber-800' => $severityValue === 'medium',
                                'bg-orange-50 text-orange-800' => $severityValue === 'high',
                                'bg-red-50 text-red-700' => $severityValue === 'critical',
                                'bg-gray-100 text-gray-600' => !$severityValue,
                            ])>
                                {{ $severityValue ? str($severityValue)->title() : 'Not specified' }}
                            </span>

                            {{-- Maintenance Requirement --}}
                            @if($isMaintenanceRequired)

                                <span class="inline-flex items-center rounded-md bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">
                                    Requires Maintenance
                                </span>

                            @else

                                <span class="inline-flex items-center rounded-md bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">
                                    Observation Only
                                </span>

                            @endif

                            {{-- Finding Source --}}
                            <span class="inline-flex items-center rounded-md bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                                {{ $sourceBadge }}
                            </span>

                        </div>

                    </div>

                    {{-- Accordion Chevron --}}
                    <div class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-400 transition-colors duration-200 group-hover:bg-gray-100 group-hover:text-gray-700">

                        <svg
                            class="h-5 w-5 transition-transform duration-200"
                            :class="{ 'rotate-180': expanded }"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.8"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="m19 9-7 7-7-7" />
                        </svg>

                    </div>

                </button>

                {{-- Collapsible Finding Details --}}
                <div
                    id="{{ $findingPanelId }}"
                    x-cloak
                    x-show="expanded"
                    x-collapse
                    class="border-t border-gray-100"
                >

                    <div class="space-y-6 bg-gray-50/40 p-4 sm:p-5">

                        {{-- 01. Condition Assessment --}}
                        <section class="space-y-3">

                            {{-- Section Heading --}}
                            <div class="flex items-center gap-2.5">

                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M2.25 12s3.5-7 9.75-7 9.75 7 9.75 7-3.5 7-9.75 7-9.75-7-9.75-7Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </div>

                                <div>
                                    <h4 class="text-sm font-semibold text-gray-900">
                                        Condition Assessment
                                    </h4>

                                    <p class="mt-0.5 text-xs text-gray-500">
                                        Condition observed during inspection.
                                    </p>
                                </div>

                            </div>

                            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">

                                {{-- Observed Condition --}}
                                <div class="rounded-lg border border-gray-200 bg-white p-4">

                                    <div class="mb-2 flex items-center gap-2">

                                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>

                                        <h5 class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Observed Condition
                                        </h5>

                                    </div>

                                    <p class="whitespace-pre-line text-sm leading-6 text-gray-700">
                                        {{ $finding->before_description ?: 'No observed condition recorded.' }}
                                    </p>

                                </div>

                                {{-- Defect Description --}}
                                <div class="rounded-lg border border-gray-200 bg-white p-4">

                                    <div class="mb-2 flex items-center gap-2">

                                        <span class="h-1.5 w-1.5 rounded-full bg-orange-500"></span>

                                        <h5 class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Defect Description
                                        </h5>

                                    </div>

                                    <p class="whitespace-pre-line text-sm leading-6 text-gray-700">
                                        {{ $finding->description ?: 'No additional description provided.' }}
                                    </p>

                                </div>

                            </div>

                        </section>

                        {{-- 02. Inspector Assessment --}}
                        @if($finding->recommendation || $finding->inspector_note)

                            <section class="space-y-3">

                                {{-- Section Heading --}}
                                <div class="flex items-center gap-2.5">

                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                            stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7l5 5v11a2 2 0 0 1-2 2Z" />
                                        </svg>
                                    </div>

                                    <div>
                                        <h4 class="text-sm font-semibold text-gray-900">
                                            Inspector Assessment
                                        </h4>

                                        <p class="mt-0.5 text-xs text-gray-500">
                                            Recommendations and additional observations.
                                        </p>
                                    </div>

                                </div>

                                <div class="space-y-3">

                                    {{-- Recommendation --}}
                                    @if($finding->recommendation)

                                        <div class="rounded-lg border border-gray-200 border-l-2 border-l-indigo-400 bg-white p-4">

                                            <div class="mb-2 flex items-center gap-2">

                                                <svg class="h-4 w-4 shrink-0 text-indigo-500"
                                                    fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M12 18v-5.25m0 0a6 6 0 0 0 6-6 6 6 0 0 0-12 0 6 6 0 0 0 6 6Zm-3 8.25h6" />
                                                </svg>

                                                <h5 class="text-xs font-semibold uppercase tracking-wide text-gray-600">
                                                    Recommendation
                                                </h5>

                                            </div>

                                            <p class="whitespace-pre-line text-sm leading-6 text-gray-700">
                                                {{ $finding->recommendation }}
                                            </p>

                                        </div>

                                    @endif

                                    {{-- Inspector Notes --}}
                                    @if($finding->inspector_note)

                                        <div class="rounded-lg border border-gray-200 bg-white p-4">

                                            <div class="mb-2 flex items-center gap-2">

                                                <svg class="h-4 w-4 shrink-0 text-gray-400"
                                                    fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M8 10h8m-8 4h5m-9 6 3.5-3.5H18a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v15Z" />
                                                </svg>

                                                <h5 class="text-xs font-semibold uppercase tracking-wide text-gray-600">
                                                    Inspector Notes
                                                </h5>

                                            </div>

                                            <p class="whitespace-pre-line text-sm leading-6 text-gray-700">
                                                {{ $finding->inspector_note }}
                                            </p>

                                        </div>

                                    @endif

                                </div>

                            </section>

                        @endif

                        {{-- 03. Recurrence Information --}}
                        <!-- @if($finding->previousDefect)

                            <section>

                                <div class="rounded-lg border border-amber-200/80 bg-amber-50/50 p-4">

                                    <div class="flex items-start gap-3">

                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">

                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M4.5 15.75a7.5 7.5 0 0 0 12.2 2.9l2.05-2.05M19.5 8.25a7.5 7.5 0 0 0-12.2-2.9L5.25 7.4m0 0V3.75m0 3.65H8.9m11.1 8.85V12.6m0 3.65h-3.65" />
                                            </svg>

                                        </div>

                                        <div class="min-w-0 flex-1">

                                            <h4 class="text-sm font-semibold text-gray-900">
                                                Recurring Defect
                                            </h4>

                                            <p class="mt-1 text-sm leading-6 text-gray-600">
                                                This finding is associated with a previously recorded defect.
                                            </p>

                                            <div class="mt-3 rounded-lg border border-gray-200 bg-white p-3">

                                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                                    Previous Defect
                                                </p>

                                                <p class="mt-1 break-words text-sm font-semibold text-gray-900">
                                                    {{ $finding->previousDefect->title }}
                                                </p>

                                                <p class="mt-1 text-xs text-gray-500">
                                                    Defect ID: #{{ $finding->previousDefect->id }}
                                                </p>

                                            </div>

                                        </div>

                                    </div>

                                </div>

                            </section>

                        @endif -->

                        {{-- 04. Inspection Photographs --}}
                        <section class="border-t border-gray-200 pt-5">

                            <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">

                                <div class="flex items-center gap-2.5">

                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600">

                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                            stroke="currentColor" stroke-width="1.8">
                                            <rect x="3" y="3" width="18" height="18" rx="2" />
                                            <circle cx="8.5" cy="8.5" r="1.5" />
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m21 15-5-5L5 21" />
                                        </svg>

                                    </div>

                                    <div>
                                        <h4 class="text-sm font-semibold text-gray-900">
                                            Inspection Photographs
                                        </h4>

                                        <p class="mt-0.5 text-xs text-gray-500">
                                            Visual evidence captured during inspection.
                                        </p>
                                    </div>

                                </div>

                                <span class="text-xs font-medium text-gray-500">
                                    {{ $finding->attachments->count() }} / 5 photos
                                </span>

                            </div>

                            @if($finding->attachments->isNotEmpty())

                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">

                                    @foreach($finding->attachments as $attachment)

                                        <a
                                            href="{{ asset('storage/' . $attachment->file_path) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="group overflow-hidden rounded-lg border border-gray-200 bg-white transition duration-200 hover:border-indigo-300 hover:shadow-sm"
                                        >

                                            <div class="overflow-hidden bg-gray-100">

                                                <img
                                                    src="{{ asset('storage/' . $attachment->file_path) }}"
                                                    alt="{{ $attachment->file_name }}"
                                                    loading="lazy"
                                                    class="aspect-[4/3] w-full object-cover transition duration-300 group-hover:scale-[1.03]"
                                                >

                                            </div>

                                            <div class="p-2.5">

                                                <p class="truncate text-xs font-medium text-gray-700 group-hover:text-indigo-700">
                                                    {{ $attachment->file_name }}
                                                </p>

                                                <p class="mt-1 text-[11px] text-gray-400">
                                                    {{ number_format(($attachment->file_size ?? 0) / 1024, 1) }} KB
                                                </p>

                                            </div>

                                        </a>

                                    @endforeach

                                </div>

                            @else

                                <div class="rounded-lg border border-dashed border-gray-300 bg-white px-4 py-7 text-center">

                                    <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-lg bg-gray-100 text-gray-400">

                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                            stroke="currentColor" stroke-width="1.8">
                                            <rect x="3" y="3" width="18" height="18" rx="2" />
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m8 14 2-2 3 3 2-2 3 3" />
                                        </svg>

                                    </div>

                                    <p class="mt-2 text-sm font-medium text-gray-600">
                                        No photographs attached
                                    </p>

                                    <p class="mt-1 text-xs text-gray-400">
                                        No visual evidence was uploaded for this finding.
                                    </p>

                                </div>

                            @endif

                        </section>

                    </div>

                </div>

            </article>

        @empty

            {{-- Empty State --}}
            <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-5 py-10 text-center">

                <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-white text-gray-400 shadow-sm">

                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7l5 5v11a2 2 0 0 1-2 2Z" />
                    </svg>

                </div>

                <h3 class="mt-3 text-sm font-semibold text-gray-800">
                    No findings recorded
                </h3>

                <p class="mt-1 text-sm text-gray-500">
                    No defects or abnormal conditions were identified during this inspection.
                </p>

            </div>

        @endforelse

    </div>

</section>



        {{-- Administrator Review Panel --}}
        @if($canReview && $isSubmitted)

            <section class="overflow-hidden rounded-xl border border-indigo-200 bg-white shadow-sm">

                <div class="border-b border-indigo-100 bg-indigo-50/60 px-5 py-5 sm:px-6">

                    <div class="flex items-start gap-3">

                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m9 12 2 2 4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </div>

                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">
                                Administrator Review
                            </h2>

                            <p class="mt-1 text-sm text-gray-600">
                                Review the inspection findings and select the appropriate decision.
                            </p>
                        </div>

                    </div>

                </div>

                <div class="p-5 sm:p-6">

                    <form method="POST" action="{{ route('inspections.review', $inspection) }}"
                        x-data="{ decision: 'accepted' }"
                        onsubmit="return confirm('Are you sure you want to record this review decision?')">

                        @csrf

                        {{-- Decision --}}
                        <div>
                            <label for="decision" class="mb-2 block text-sm font-semibold text-gray-800">
                                Review Decision
                            </label>

                            <select name="decision" id="decision" x-model="decision" required
                                class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">

                                <option value="accepted">
                                    Accept Inspection
                                </option>

                                @if($maintenanceFindingCount > 0)
                                    <option value="maintenance_required">
                                        Maintenance Required
                                    </option>
                                @endif

                                <option value="returned">
                                    Return for Correction
                                </option>

                            </select>
                        </div>

                        {{-- Maintenance information --}}
                        <div x-show="decision === 'maintenance_required'" x-cloak
                            class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4">

                            <p class="text-sm font-semibold text-red-800">
                                Corrective Maintenance
                            </p>

                            <p class="mt-1 text-sm text-red-700">
                                {{ $maintenanceFindingCount }} finding(s) are marked as requiring maintenance.
                                Only these findings will be included in the generated corrective maintenance record.
                            </p>

                        </div>

                        {{-- Return information --}}
                        <div x-show="decision === 'returned'" x-cloak
                            class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4">

                            <p class="text-sm font-semibold text-amber-900">
                                Return for Correction
                            </p>

                            <p class="mt-1 text-sm text-amber-800">
                                The inspector will be able to edit and resubmit this inspection.
                                A review remark is required.
                            </p>

                        </div>

                        {{-- Review Remark --}}
                        <div class="mt-5">

                            <label for="review_remark" class="mb-2 block text-sm font-semibold text-gray-800">
                                Review Remarks
                                <span class="font-normal text-gray-400">(Required when returning)</span>
                            </label>

                            <textarea name="remark" id="review_remark" rows="4" maxlength="5000"
                                :required="decision === 'returned'" placeholder="Enter your review comments or instructions..."
                                class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"></textarea>

                        </div>

                        {{-- Submit --}}
                        <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">

                            <button type="reset" @click="decision = 'accepted'"
                                class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                                Reset
                            </button>

                            <button type="submit"
                                class="inline-flex h-10 items-center justify-center rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white transition hover:bg-indigo-700">
                                Record Review Decision
                            </button>

                        </div>

                    </form>

                </div>

            </section>

        @endif

        {{-- Review History --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">

            <h2 class="text-lg font-semibold text-gray-900">
                Review History
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Record of administrator decisions and inspection corrections.
            </p>

            <div class="mt-6 space-y-5">

                @forelse($inspection->reviews->sortBy('reviewed_at') as $review)

                    @php
                        $decision = $review->decision;

                        $decisionValue = $decision instanceof \BackedEnum
                            ? $decision->value
                            : $decision;
                    @endphp

                    <div class="flex gap-3">

                        <div class="flex flex-col items-center">

                            <div @class([
                                'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg',
                                'bg-amber-50 text-amber-700' => $decisionValue === 'returned',
                                'bg-green-50 text-green-700' => $decisionValue === 'accepted',
                                'bg-red-50 text-red-700' => $decisionValue === 'maintenance_required',
                            ])>

                                @if($decisionValue === 'returned')
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M9 14 4 9l5-5M4 9h11a5 5 0 0 1 0 10h-2" />
                                    </svg>
                                @elseif($decisionValue === 'accepted')
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                                    </svg>
                                @else
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v3m0 4h.01M10.3 3.8 1.9 18.3A2 2 0 0 0 3.6 21h16.8a2 2 0 0 0 1.7-2.7L13.7 3.8a2 2 0 0 0-3.4 0Z" />
                                    </svg>
                                @endif

                            </div>

                            @unless($loop->last)
                                <div class="mt-2 h-full w-px bg-gray-200"></div>
                            @endunless

                        </div>

                        <div class="min-w-0 flex-1 pb-5">

                            <div class="flex flex-wrap items-center gap-2">

                                <p class="font-semibold text-gray-900">
                                    {{ str($decisionValue)->replace('_', ' ')->title() }}
                                </p>

                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-amber-100 text-amber-800' => $decisionValue === 'returned',
                                    'bg-green-100 text-green-700' => $decisionValue === 'accepted',
                                    'bg-red-100 text-red-700' => $decisionValue === 'maintenance_required',
                                ])>
                                    {{ str($decisionValue)->replace('_', ' ')->title() }}
                                </span>

                            </div>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ $review->reviewer?->name ?? 'Unknown reviewer' }}
                                ·
                                {{ $review->reviewed_at?->format('d M Y, H:i') ?? '-' }}
                            </p>

                            <div class="mt-3 rounded-lg bg-gray-50 p-3">

                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Review Remarks
                                </p>

                                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-700">
                                    {{ $review->remark ?: 'No remarks provided.' }}
                                </p>

                            </div>

                        </div>

                    </div>

                @empty

                    <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 px-4 py-7 text-center">
                        <p class="text-sm font-medium text-gray-700">
                            No review history yet
                        </p>

                        <p class="mt-1 text-sm text-gray-500">
                            Review decisions will appear here after an administrator reviews this inspection.
                        </p>
                    </div>

                @endforelse

            </div>

        </section>

        {{-- Generated Maintenance Record --}}
        @if($inspection->maintenanceRecord)

            <section class="rounded-xl border border-green-200 bg-white p-5 shadow-sm sm:p-6">

                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                    <div class="flex items-start gap-3">

                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7l5 5v11a2 2 0 0 1-2 2Z" />
                            </svg>
                        </div>

                        <div>
                            <h2 class="font-semibold text-gray-900">
                                Generated Corrective Maintenance
                            </h2>

                            <p class="mt-1 text-sm text-gray-500">
                                This inspection has generated a linked maintenance record.
                            </p>

                            <p class="mt-2 text-sm font-semibold text-gray-900">
                                {{ $inspection->maintenanceRecord->title }}
                            </p>

                            <p class="mt-1 text-xs text-gray-500">
                                {{ str($inspection->maintenanceRecord->status instanceof \BackedEnum
                ? $inspection->maintenanceRecord->status->value
                : $inspection->maintenanceRecord->status)
                ->replace('_', ' ')
                ->title() }}
                            </p>
                        </div>

                    </div>

                    <a href="{{ route('maintenance.show', $inspection->maintenanceRecord) }}"
                        class="inline-flex h-10 shrink-0 items-center justify-center rounded-lg bg-gray-900 px-4 text-sm font-medium text-white transition hover:bg-gray-800">
                        View Maintenance
                    </a>

                </div>

            </section>

        @endif

    </div>

@endsection