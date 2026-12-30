@extends('layouts.app')

@section('title', 'Inspection Details')

@section('content')

    @php
        use App\Models\InspectionChecklistResult;

        $status = $inspection->status;
        $statusValue = $status instanceof \BackedEnum ? $status->value : $status;

        $type = $inspection->inspection_type;
        $typeValue = $type instanceof \BackedEnum ? $type->value : $type;

        $isVehicle = $inspection->isVehicleInspection();
        $isCrane = $inspection->isCraneInspection();

        $canUpdate = auth()->user()->can('update', $inspection);
        $canSubmit = auth()->user()->can('submit', $inspection);
        $canReview = auth()->user()->can('review', $inspection);
        $canDelete = auth()->user()->can('delete', $inspection);

        $isDraft = $statusValue === 'draft';
        $isSubmitted = $statusValue === 'submitted';
        $isReturned = $statusValue === 'returned';
        $isAccepted = $statusValue === 'accepted';
        $isMaintenanceRequired = $statusValue === 'maintenance_required';

        $maintenanceFindingCount = $inspection->checklistResults
            ->filter(fn($result) => $result->requiresRepair())
            ->count();

        /*
        | Status Description
        */

        $statusDescription = match ($statusValue) {
            'draft' => 'This inspection is being prepared and has not yet been submitted for review.',
            'submitted' => 'This inspection has been submitted and is waiting for administrator review.',
            'returned' => 'This inspection was returned to the inspector for correction.',
            'accepted' => 'This inspection has been reviewed and accepted.',
            'maintenance_required' => 'This inspection requires corrective maintenance.',
            default => 'Inspection status information.',
        };

        /*
        | Checklist Result Descriptions
        */

        $resultDescriptions = [
            InspectionChecklistResult::RESULT_NORMAL => 'Normal',
            InspectionChecklistResult::RESULT_URGENT_FIX => 'Urgent Fix',
            InspectionChecklistResult::RESULT_NEED_FIXING => 'Need Fixing',
            InspectionChecklistResult::RESULT_NEED_ADJUST => 'Need Adjustment',
            InspectionChecklistResult::RESULT_ADDED => 'Added',
            InspectionChecklistResult::RESULT_TIGHTENED => 'Tightened',

            // Crane-specific result
            InspectionChecklistResult::RESULT_CLEANED => 'Cleaned',
        ];

        /*
        | Checklist Result Styles
        */

        $resultStyles = [
            InspectionChecklistResult::RESULT_NORMAL => 'bg-green-50 text-green-700 border-green-200',
            InspectionChecklistResult::RESULT_URGENT_FIX => 'bg-red-50 text-red-700 border-red-200',
            InspectionChecklistResult::RESULT_NEED_FIXING => 'bg-orange-50 text-orange-700 border-orange-200',
            InspectionChecklistResult::RESULT_NEED_ADJUST => 'bg-amber-50 text-amber-700 border-amber-200',
            InspectionChecklistResult::RESULT_ADDED => 'bg-blue-50 text-blue-700 border-blue-200',
            InspectionChecklistResult::RESULT_TIGHTENED => 'bg-indigo-50 text-indigo-700 border-indigo-200',

            // Crane-specific result
            InspectionChecklistResult::RESULT_CLEANED => 'bg-teal-50 text-teal-700 border-teal-200',
        ];

        /*
        | Review Workflow Steps
        */

        $workflowSteps = [
            'draft' => 'Draft',
            'submitted' => 'Submitted',
        ];

        if ($isReturned) {
            $workflowSteps['returned'] = 'Returned';
        } elseif ($isAccepted) {
            $workflowSteps['accepted'] = 'Accepted';
        } elseif ($isMaintenanceRequired) {
            $workflowSteps['maintenance_required'] = 'Maintenance Required';
        }

        $completedSteps = match ($statusValue) {
            'submitted', 'returned', 'accepted', 'maintenance_required' => ['draft'],
            default => [],
        };

        if (in_array($statusValue, ['returned', 'accepted', 'maintenance_required'], true)) {
            $completedSteps[] = 'submitted';
        }
    @endphp

    <div class="space-y-6">

        {{-- PAGE HEADER --}}

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div class="min-w-0">
                <h1 class="text-2xl font-bold text-gray-900">
                    {{ $inspection->inspection_no }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">

                    @if ($isVehicle)
                        {{ $inspection->vehicle?->vehicle_code ?? '-' }}

                        @if ($inspection->vehicle?->name)
                            — {{ $inspection->vehicle->name }}
                        @endif
                    @elseif($isCrane)
                        {{ $inspection->crane?->crane_code ?? '-' }}

                        @if ($inspection->crane?->crane_name)
                            — {{ $inspection->crane->crane_name }}
                        @endif
                    @endif

                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">

                @if ($canUpdate)
                    <a href="{{ route('inspections.edit', $inspection) }}"
                        class="inline-flex h-10 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-4 text-sm font-medium text-blue-700 transition hover:bg-blue-100">
                        Edit
                    </a>
                @endif

                @if ($canDelete)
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

                <a href="{{ $isCrane ? route('crane-inspections.index') : route('inspections.index') }}"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-gray-900 px-4 text-sm font-medium text-white transition hover:bg-gray-800">
                    Back
                </a>

            </div>
        </div>

        {{-- FLASH MESSAGES --}}

        @if (session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-4">

                <p class="font-medium text-red-800">
                    Please correct the following errors:
                </p>

                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

            </div>
        @endif

        {{-- INSPECTION WORKFLOW --}}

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

                @foreach ($workflowSteps as $value => $label)
                    @php
                        $isCurrentStep = $statusValue === $value;
                        $isCompletedStep = in_array($value, $completedSteps, true);
                    @endphp

                    <div @class([
                        'rounded-full px-3 py-2 text-xs font-semibold',
                        'bg-gray-900 text-white' => $isCurrentStep,
                        'bg-green-100 text-green-700' => $isCompletedStep,
                        'bg-gray-100 text-gray-500' => !$isCurrentStep && !$isCompletedStep,
                    ])>
                        {{ $label }}
                    </div>

                    @if (!$loop->last)
                        <span class="text-gray-300">→</span>
                    @endif
                @endforeach

            </div>

            @if ($isReturned)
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

            @if ($canSubmit)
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

        {{-- INSPECTION INFORMATION --}}

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            <div class="border-b border-gray-200 px-5 py-4">
                <h3 class="text-lg font-semibold text-gray-900">
                    Inspection Information
                </h3>

                <p class="mt-1 text-sm text-gray-500">
                    Inspection details and information about the inspected asset.
                </p>
            </div>

            <div class="space-y-6 p-5">

                {{-- General Information --}}

                <div>
                    <h4 class="mb-3 text-sm font-semibold text-gray-700">
                        General Information
                    </h4>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">

                        <div>
                            <p class="text-xs text-gray-500">Inspection Number</p>
                            <p class="mt-1 text-sm font-medium text-gray-900">
                                {{ $inspection->inspection_no }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Inspection Date</p>
                            <p class="mt-1 text-sm font-medium text-gray-900">
                                {{ $inspection->inspection_date?->format('d M Y') ?? '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Inspection Type</p>
                            <p class="mt-1 text-sm font-medium text-gray-900">
                                {{ $typeValue ? str($typeValue)->replace('_', ' ')->title() : '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Inspector</p>
                            <p class="mt-1 text-sm font-medium text-gray-900">
                                {{ $inspection->inspector?->name ?? '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Asset Type</p>
                            <p class="mt-1 text-sm font-medium text-gray-900">
                                {{ $isVehicle ? 'Vehicle' : ($isCrane ? 'Crane' : '—') }}
                            </p>
                        </div>

                    </div>
                </div>

                <div class="border-t border-gray-100"></div>

                {{-- Vehicle Information --}}

                @if ($isVehicle)

                    <div>

                        <div class="mb-4 flex items-center gap-2">
                            <h4 class="text-sm font-semibold text-gray-700">
                                Vehicle Information
                            </h4>

                            <span class="rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700">
                                Vehicle
                            </span>
                        </div>

                        @if ($inspection->vehicle)
                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">

                                <div>
                                    <p class="text-xs text-gray-500">Vehicle Code</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ $inspection->vehicle->vehicle_code }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Vehicle Name</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ $inspection->vehicle->name }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Registration Number</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ $inspection->vehicle->registration_number ?: '—' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Brand</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ $inspection->vehicle->brand ?: '—' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Model</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ $inspection->vehicle->model ?: '—' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Inspection Kilometer Reading</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ number_format($inspection->current_kilometers ?? 0) }} km
                                    </p>
                                </div>

                            </div>
                        @else
                            <p class="text-sm text-red-600">
                                The associated vehicle could not be found.
                            </p>
                        @endif

                    </div>

                    {{-- Crane Information --}}
                @elseif($isCrane)
                    <div>

                        <div class="mb-4 flex items-center gap-2">
                            <h4 class="text-sm font-semibold text-gray-700">
                                Crane Information
                            </h4>

                            <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">
                                Crane
                            </span>
                        </div>

                        @if ($inspection->crane)
                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">

                                <div>
                                    <p class="text-xs text-gray-500">Crane Code</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ $inspection->crane->crane_code }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Crane Name</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ $inspection->crane->crane_name }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Crane Type</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ $inspection->crane->crane_type }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Manufacturer</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ $inspection->crane->manufacturer ?: '—' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Model</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ $inspection->crane->model ?: '—' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Serial Number</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ $inspection->crane->serial_number ?: '—' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Installation Date</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ $inspection->crane->installation_date?->format('d M Y') ?? '—' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Crane Status</p>
                                    <p class="mt-1 text-sm font-medium text-gray-900">
                                        {{ ucfirst($inspection->crane->status ?? '—') }}
                                    </p>
                                </div>

                            </div>
                        @else
                            <p class="text-sm text-red-600">
                                The associated crane could not be found.
                            </p>
                        @endif

                    </div>

                @endif

                {{-- General Remark --}}

                <div class="border-t border-gray-100 pt-5">

                    <p class="text-xs text-gray-500">
                        General Remark
                    </p>

                    <p class="mt-1 whitespace-pre-line text-sm text-gray-800">
                        {{ $inspection->remark ?: 'No remarks provided.' }}
                    </p>

                </div>

                {{-- Timestamps --}}

                <div class="border-t border-gray-100 pt-5">

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                        <div>
                            <p class="text-xs text-gray-500">Created At</p>
                            <p class="mt-1 text-sm text-gray-700">
                                {{ $inspection->created_at?->format('d M Y, h:i A') ?? '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Last Updated</p>
                            <p class="mt-1 text-sm text-gray-700">
                                {{ $inspection->updated_at?->format('d M Y, h:i A') ?? '—' }}
                            </p>
                        </div>

                    </div>

                </div>

            </div>

        </section>

        {{-- INSPECTION CHECKLIST --}}

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            <div class="border-b border-gray-100 px-5 py-5 sm:px-6">

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-gray-900">
                            Inspection Checklist
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            Inspection responses recorded against each defect title.
                        </p>
                    </div>

                    <span
                        class="inline-flex w-fit items-center rounded-full border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-600">
                        {{ $inspection->checklistResults->count() }}
                        {{ \Illuminate\Support\Str::plural('item', $inspection->checklistResults->count()) }}
                    </span>

                </div>

            </div>

            <div class="space-y-6 p-5 sm:p-6">

                @php
                    $checklistGroups = $inspection->checklistResults
                        ->sortBy('title_snapshot')
                        ->groupBy('defect_type_id');
                @endphp

                @forelse($checklistGroups as $groupResults)

                    @php
                        $defectType = $groupResults->first()->defectType;
                    @endphp

                    <div class="overflow-hidden rounded-xl border border-gray-200">

                        {{-- Defect Type Header --}}

                        <div
                            class="flex flex-col gap-2 border-b border-gray-200 bg-gray-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">

                            <div>
                                <h3 class="text-sm font-semibold text-gray-900">
                                    {{ $defectType?->name ?? 'Previously Recorded Defect Type' }}
                                </h3>

                                <p class="mt-0.5 text-xs text-gray-500">
                                    Inspection checklist responses
                                </p>
                            </div>

                            <span class="text-xs font-medium text-gray-500">
                                {{ $groupResults->count() }}
                                {{ \Illuminate\Support\Str::plural('response', $groupResults->count()) }}
                            </span>

                        </div>

                        {{-- Checklist Table --}}

                        <div class="overflow-x-auto">

                            <table class="w-full min-w-[760px] text-left">

                                <thead class="bg-white">

                                    <tr class="border-b border-gray-100">

                                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Defect Title
                                        </th>

                                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Result
                                        </th>

                                        @if ($isVehicle)
                                            <th
                                                class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                                Left
                                            </th>

                                            <th
                                                class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                                Right
                                            </th>
                                        @elseif($isCrane)
                                            <th
                                                class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                                Correct
                                            </th>

                                            <th
                                                class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                                Incorrect
                                            </th>
                                        @endif

                                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Inspector Note
                                        </th>

                                    </tr>

                                </thead>

                                <tbody class="divide-y divide-gray-100">

                                    @foreach ($groupResults as $result)
                                        @php
                                            $resultCode = $result->result_code;

                                            $firstResponse = $isVehicle ? $result->is_left : $result->is_correct;

                                            $secondResponse = $isVehicle ? $result->is_right : $result->is_incorrect;
                                        @endphp

                                        <tr class="transition-colors hover:bg-gray-50/70">

                                            {{-- Defect Title --}}
                                            <td class="px-4 py-3.5">
                                                <p class="text-sm font-medium text-gray-900">
                                                    {{ $result->title_snapshot }}
                                                </p>
                                            </td>

                                            {{-- Result --}}
                                            <td class="whitespace-nowrap px-4 py-3.5">
                                                <span @class([
                                                    'inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1.5 text-xs font-semibold',
                                                    $resultStyles[$resultCode] ?? 'border-gray-200 bg-gray-50 text-gray-600',
                                                ])>
                                                    {{ $resultCode }}

                                                    <span class="font-medium">
                                                        {{ $resultDescriptions[$resultCode] ?? 'Unknown' }}
                                                    </span>
                                                </span>
                                            </td>

                                            @if ($isVehicle)
                                                {{-- Vehicle: Left / Right --}}
                                                <td class="px-4 py-3 text-center">
                                                    @if ($result->is_left === true)
                                                        <span class="font-bold text-green-600">✓</span>
                                                    @elseif ($result->is_left === false)
                                                        <span class="font-bold text-red-600">✕</span>
                                                    @else
                                                        <span class="text-gray-400">—</span>
                                                    @endif
                                                </td>

                                                <td class="px-4 py-3 text-center">
                                                    @if ($result->is_right === true)
                                                        <span class="font-bold text-green-600">✓</span>
                                                    @elseif ($result->is_right === false)
                                                        <span class="font-bold text-red-600">✕</span>
                                                    @else
                                                        <span class="text-gray-400">—</span>
                                                    @endif
                                                </td>
                                            @elseif ($isCrane)
                                                {{-- Crane: Correct / Incorrect --}}
                                                <td class="px-4 py-3 text-center">
                                                    @if ($result->is_correct === true)
                                                        <span
                                                            class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-green-100 font-bold text-green-700">
                                                            ✓
                                                        </span>
                                                    @endif
                                                </td>

                                                <td class="px-4 py-3 text-center">
                                                    @if ($result->is_incorrect === true)
                                                        <span
                                                            class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-red-100 font-bold text-red-700">
                                                            ✓
                                                        </span>
                                                    @endif
                                                </td>
                                            @endif

                                            {{-- Inspector Note --}}
                                            <td class="px-4 py-3.5">
                                                <p class="max-w-xs whitespace-pre-line break-words text-sm text-gray-600">
                                                    {{ $result->note ?: '—' }}
                                                </p>
                                            </td>

                                        </tr>
                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                    </div>

                @empty

                    <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-5 py-10 text-center">

                        <div
                            class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-white text-gray-400 shadow-sm">

                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7l5 5v11a2 2 0 0 1-2 2Z" />
                            </svg>

                        </div>

                        <h3 class="mt-3 text-sm font-semibold text-gray-800">
                            No checklist results recorded
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            No checklist responses have been recorded for this inspection.
                        </p>

                    </div>

                @endforelse

            </div>

        </section>

        {{-- ADMINISTRATOR REVIEW --}}

        @if ($canReview && $isSubmitted)

            <section class="overflow-hidden rounded-xl border border-indigo-200 bg-white shadow-sm">

                <div class="border-b border-indigo-100 bg-indigo-50/60 px-5 py-5 sm:px-6">

                    <div class="flex items-start gap-3">

                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm">

                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="1.8">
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

                    <form method="POST" action="{{ route('inspections.review', $inspection) }}" x-data="{ decision: 'accepted' }"
                        onsubmit="return confirm('Are you sure you want to record this review decision?')">

                        @csrf

                        <div>

                            <label for="decision" class="mb-2 block text-sm font-semibold text-gray-800">
                                Review Decision
                            </label>

                            <select name="decision" id="decision" x-model="decision" required
                                class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">

                                <option value="accepted">
                                    Accept Inspection
                                </option>

                                @if ($maintenanceFindingCount > 0)
                                    <option value="maintenance_required">
                                        Maintenance Required
                                    </option>
                                @endif

                                <option value="returned">
                                    Return for Correction
                                </option>

                            </select>

                        </div>

                        {{-- Maintenance Information --}}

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

                        {{-- Return Information --}}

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

                                <span class="font-normal text-gray-400">
                                    (Required when returning)
                                </span>

                            </label>

                            <textarea name="remark" id="review_remark" rows="4" maxlength="5000" :required="decision === 'returned'"
                                placeholder="Enter your review comments or instructions..."
                                class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"></textarea>

                        </div>

                        {{-- Actions --}}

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

        {{-- REVIEW HISTORY --}}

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

                        $decisionValue = $decision instanceof \BackedEnum ? $decision->value : $decision;
                    @endphp

                    <div class="flex gap-3">

                        <div class="flex flex-col items-center">

                            <div @class([
                                'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg',
                                'bg-amber-50 text-amber-700' => $decisionValue === 'returned',
                                'bg-green-50 text-green-700' => $decisionValue === 'accepted',
                                'bg-red-50 text-red-700' => $decisionValue === 'maintenance_required',
                            ])>

                                @if ($decisionValue === 'returned')
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M9 14 4 9l5-5M4 9h11a5 5 0 0 1 0 10h-2" />
                                    </svg>
                                @elseif($decisionValue === 'accepted')
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                                    </svg>
                                @else
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v3m0 4h.01M10.3 3.8 1.9 18.3A2 2 0 0 0 3.6 21h16.8a2 2 0 0 0 1.7-2.7L13.7 3.8a2 2 0 0 0-3.4 0Z" />
                                    </svg>
                                @endif

                            </div>

                            @unless ($loop->last)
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

        {{-- GENERATED MAINTENANCE RECORD --}}

        @if ($inspection->maintenanceRecord)
            <section class="rounded-xl border border-green-200 bg-white p-5 shadow-sm sm:p-6">

                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                    <div class="flex items-start gap-3">

                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-700">

                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="1.8">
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

                            @php
                                $maintenanceStatus = $inspection->maintenanceRecord->status;

                                $maintenanceStatusValue =
                                    $maintenanceStatus instanceof \BackedEnum
                                        ? $maintenanceStatus->value
                                        : $maintenanceStatus;
                            @endphp

                            <p class="mt-1 text-xs text-gray-500">
                                {{ str($maintenanceStatusValue)->replace('_', ' ')->title() }}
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
