@extends('layouts.app')

@section('title', 'Maintenance Details')

@section('content')

    @php
        use App\Enums\MaintenanceStatus;

        /* Safe values*/

        $maintenanceType = $maintenance->type;

        $maintenanceTypeValue = $maintenanceType instanceof \BackedEnum
            ? $maintenanceType->value
            : $maintenanceType;

        $maintenanceStatus = $maintenance->status;

        $maintenanceStatusValue = $maintenanceStatus instanceof \BackedEnum
            ? $maintenanceStatus->value
            : $maintenanceStatus;

        /* Cost calculation */

        $partsTotal = $maintenance->maintenanceParts->sum(
            fn($part) => (float) $part->total_cost
        );

        $laborCost = (float) ($maintenance->labor_cost ?? 0);

        $otherCost = (float) ($maintenance->other_cost ?? 0);

        /*
        | The maintenance record cost should normally already be calculated
        | by MaintenanceService / MaintenancePartService.
        |
        | We use the stored cost as the final authoritative value.
        */

        $totalCost = $partsTotal + $laborCost + $otherCost;

        /* Workflow */

        $workflow = [
            MaintenanceStatus::Pending,
            MaintenanceStatus::InProgress,
            MaintenanceStatus::Completed,
        ];

        /* Status helpers */

        $isPending = $maintenance->status === MaintenanceStatus::Pending;

        $isInProgress = $maintenance->status === MaintenanceStatus::InProgress;

        $isCompleted = $maintenance->status === MaintenanceStatus::Completed;

        $isCancelled = $maintenance->status === MaintenanceStatus::Cancelled;

        $canUpdate = auth()->user()->can('update', $maintenance);

        $canDelete = auth()->user()->role->value === 'admin'
            && !$isInProgress
            && !$isCompleted
            && !$isCancelled;
    @endphp

    <div class="space-y-6">

        {{--PAGE HEADER --}}

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>

                <h1 class="text-2xl font-bold text-gray-900">
                    {{ $maintenance->title }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">

                    {{ $maintenance->vehicle?->vehicle_code ?? '-' }}

                    @if($maintenance->vehicle?->name)
                        — {{ $maintenance->vehicle->name }}
                    @endif

                </p>

            </div>

            <div class="flex flex-wrap items-center gap-2">

                {{-- Edit --}}
                @if ($canUpdate)
                    <a href="{{ route('maintenance.edit', $maintenance) }}"
                        class="inline-flex h-10 items-center justify-center rounded-lg border border-blue-500 bg-blue-100 px-4 text-sm font-medium text-blue-800 transition-colors hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700 focus:outline-none">
                        Edit
                    </a>
                @endif

                {{-- Delete --}}
                @if ($canDelete)
                    <form method="POST" action="{{ route('maintenance.destroy', $maintenance) }}"
                        onsubmit="return confirm('Are you sure you want to delete this maintenance record?')">
                        @csrf
                        @method('DELETE')

                        <button type="submit"
                            class="inline-flex h-10 items-center justify-center rounded-lg bg-red-600 px-4 text-sm font-medium text-white transition-colors hover:bg-red-700 focus:outline-none">
                            Delete
                        </button>
                    </form>
                @endif

                {{-- Back --}}
                <a href="{{ route('maintenance.index') }}"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-gray-900 px-4 text-sm font-medium text-white transition-colors hover:bg-gray-800 focus:outline-none focus:ring-2">
                    Back
                </a>

            </div>

        </div>

        {{--SUCCESS MESSAGE --}}

        @if(session('success'))

            <div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>

        @endif

        {{--ERROR MESSAGE --}}

        @if(session('error'))

            <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>

        @endif

        {{--VALIDATION ERRORS --}}

        @if($errors->any())

            <div class="rounded-lg bg-red-50 p-4">

                <p class="font-medium text-red-800">
                    Please correct the following errors:
                </p>

                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-700">

                    @foreach($errors->all() as $error)

                        <li>
                            {{ $error }}
                        </li>

                    @endforeach

                </ul>

            </div>

        @endif

        {{--MAINTENANCE WORKFLOW & Status --}}

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

            <h2 class="text-lg font-semibold text-gray-900">
                Maintenance Workflow
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Current progress of this maintenance record.
            </p>

            <div class="mt-6 flex flex-wrap items-center gap-2">

                @foreach($workflow as $status)

                        @php
                            $isCurrent = $maintenance->status === $status;

                            $isCompletedStep =
                                $isCompleted
                                && in_array(
                                    $status,
                                    [
                                        MaintenanceStatus::Pending,
                                        MaintenanceStatus::InProgress,
                                        MaintenanceStatus::Completed
                                    ],
                                    true
                                );

                            $isPastStep =
                                $isCompleted
                                && $status !== MaintenanceStatus::Completed;
                        @endphp

                        <div @class([
                            'rounded-full px-4 py-2 text-sm font-medium',

                            'bg-gray-900 text-white'
                            => $isCurrent,

                            'bg-green-100 text-green-700'
                            => $isPastStep,

                            'bg-gray-100 text-gray-500'
                            => !$isCurrent && !$isPastStep,
                        ])>

                            {{ str($status->value)
                    ->replace('_', ' ')
                    ->title()
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        }}

                        </div>

                        @if(!$loop->last)

                            <span class="text-gray-400">
                                →
                            </span>

                        @endif

                @endforeach

            </div>

            {{-- Cancelled --}}

            @if($isCancelled)

                <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4">

                    <p class="font-medium text-red-800">
                        Maintenance Cancelled
                    </p>

                    <p class="mt-1 text-sm text-red-700">
                        This maintenance record was cancelled and can no longer
                        continue through the normal workflow.
                    </p>

                </div>

            @endif

            {{-- Completed Status shows in workflow block --}}

            <!-- @if($isCompleted)

                    <div class="mt-5 rounded-lg border border-green-200 bg-green-50 p-4">

                        <p class="font-medium text-green-800">
                            Maintenance Completed
                        </p>

                        <p class="mt-1 text-sm text-green-700">
                            This maintenance record has been completed.
                        </p>

                    </div>

                @endif -->

        </div>

        {{--MAINTENANCE INFORMATION --}}

        <div class="rounded-xl bg-white p-6 shadow-sm">

            <h2 class="mb-6 text-lg font-semibold text-gray-900">
                Maintenance Information
            </h2>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">

                {{-- Vehicle --}}

                <div>

                    <p class="text-sm text-gray-500">
                        Vehicle
                    </p>

                    <p class="mt-1 font-medium text-gray-900">

                        {{ $maintenance->vehicle?->vehicle_code ?? '-' }}

                        @if($maintenance->vehicle?->name)
                            — {{ $maintenance->vehicle->name }}
                        @endif

                    </p>

                </div>

                {{-- Type --}}

                <div>
                    <p class="text-sm text-gray-500">
                        Type
                    </p>

                    <p class="mt-1">
                        <span @class([
                            'inline-flex rounded-full px-3 py-1 text-xs font-semibold',

                            'bg-purple-100 text-purple-700' =>
                                $maintenanceTypeValue === 'preventive',

                            'bg-orange-100 text-orange-700' =>
                                $maintenanceTypeValue === 'corrective',

                            'bg-indigo-100 text-indigo-700' =>
                                $maintenanceTypeValue === 'inspection',
                        ])>
                            {{ $maintenanceTypeValue ? str($maintenanceTypeValue)->replace('_', ' ')->title() : '-' }}
                        </span>
                    </p>
                </div>

                {{-- Status --}}

                <div>
                    <p class="text-sm text-gray-500">
                        Status
                    </p>

                    <p class="mt-1">
                        @if ($maintenanceStatusValue)
                                        <span @class([
                                            'inline-flex rounded-full px-3 py-1 text-xs font-semibold',

                                            'bg-yellow-100 text-yellow-700' =>
                                                $maintenanceStatusValue === 'pending',

                                            'bg-blue-100 text-blue-700' =>
                                                $maintenanceStatusValue === 'in_progress',

                                            'bg-green-100 text-green-700' =>
                                                $maintenanceStatusValue === 'completed',

                                            'bg-red-100 text-red-700' =>
                                                $maintenanceStatusValue === 'cancelled',
                                        ])>
                                            {{ str($maintenanceStatusValue)
                            ->replace('_', ' ')
                            ->title() }}
                                        </span>
                        @else
                            <span class="text-gray-900">-</span>
                        @endif
                    </p>
                </div>

                {{-- Schedule --}}

                <div>

                    <p class="text-sm text-gray-500">
                        Preventive Schedule
                    </p>

                    <p class="mt-1 font-medium text-gray-900">

                        {{ $maintenance->maintenanceSchedule?->title ?? 'Not linked' }}

                    </p>

                </div>

                {{-- Reported At --}}

                <div>

                    <p class="text-sm text-gray-500">
                        Reported At
                    </p>

                    <p class="mt-1 font-medium text-gray-900">

                        {{ $maintenance->reported_at
        ? $maintenance->reported_at->format('d M Y H:i')
        : '-'
                                                                                                                                                                                                                                                                                                                                        }}

                    </p>

                </div>

                {{-- Started At --}}

                <div>

                    <p class="text-sm text-gray-500">
                        Started At
                    </p>

                    <p class="mt-1 font-medium text-gray-900">

                        {{ $maintenance->started_at
        ? $maintenance->started_at->format('d M Y H:i')
        : '-'
                                                                                                                                                                                                                                                                                                                                        }}

                    </p>

                </div>

                {{-- Completed At --}}

                <div>

                    <p class="text-sm text-gray-500">
                        Completed At
                    </p>

                    <p class="mt-1 font-medium text-gray-900">

                        {{ $maintenance->completed_at
        ? $maintenance->completed_at->format('d M Y H:i')
        : '-'
                                                                                                                                                                                                                                                                                                                                        }}

                    </p>

                </div>

                {{-- Service Kilometers --}}

                <div>

                    <p class="text-sm text-gray-500">
                        Service Kilometers
                    </p>

                    <p class="mt-1 font-medium text-gray-900">

                        {{ $maintenance->service_kilometers !== null
        ? number_format($maintenance->service_kilometers) . ' km'
        : '-'
                                                                                                                                                                                                                                                                                                                                        }}

                    </p>

                </div>

                {{-- Service Provider --}}

                <div>

                    <p class="text-sm text-gray-500">
                        Service Provider
                    </p>

                    <p class="mt-1 font-medium text-gray-900">
                        {{ $maintenance->service_provider ?: '-' }}
                    </p>

                </div>

            </div>

            {{-- Description --}}

            <div class="mt-6 border-t border-gray-200 pt-6">

                <h3 class="font-medium text-gray-900">
                    Description
                </h3>

                <p class="mt-2 whitespace-pre-line text-gray-600">
                    {{ $maintenance->description ?: '-' }}
                </p>

            </div>

            {{-- Notes --}}

            <div class="mt-6 border-t border-gray-200 pt-6">

                <h3 class="font-medium text-gray-900">
                    Notes
                </h3>

                <p class="mt-2 whitespace-pre-line text-gray-600">
                    {{ $maintenance->notes ?: '-' }}
                </p>

            </div>

        </div>


        {{-- MAINTENANCE VISITS --}}

        <section id="maintenance-visits-section" x-data="maintenanceVisits({
                                                visitCount: {{ $maintenance->visits->count() }},
                                                hasActiveVisit: @js($hasActiveVisit),
                                                isPending: @js($isPending),
                                                canUpdate: @js($canUpdate),
                                                isInProgress: @js($isInProgress),
                                                isCompleted: @js($isCompleted),
                                            })" @complete-visit.window="completeVisit($event.detail.button)"
            class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

            {{-- SECTION HEADER --}}
            <div class="border-b border-gray-100 px-4 py-5 sm:px-6">
                <div class="flex items-start justify-between gap-3">

                    <div class="flex items-start gap-3">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1Z" />
                            </svg>
                        </div>

                        <div>
                            <h2 class="text-lg font-bold tracking-tight text-gray-900">
                                Maintenance Visits
                            </h2>
                            <p class="mt-1 text-sm leading-relaxed text-gray-500">
                                Track inspections, repairs, and testing activities across multiple visits.
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-col items-end gap-2">

                        {{-- VISIT COUNT --}}
                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600"
                            x-text="visitCount + (visitCount === 1 ? ' visit' : ' visits')">
                            {{ $maintenance->visits->count() }}
                            {{ \Illuminate\Support\Str::plural('visit', $maintenance->visits->count()) }}
                        </span>

                        {{-- VISIT STATUS NOTICE --}}
                        @if($hasActiveVisit)

                            {{-- ACTIVE VISIT --}}
                            <span x-show="hasActiveVisit" x-cloak
                                class="inline-flex max-w-full items-center gap-1.5 px-2.5 py-1.5 text-[11px] font-medium text-orange-700">

                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 9v3m0 4h.01M10.3 3.8 1.9 18.3A2 2 0 0 0 3.6 21h16.8a2 2 0 0 0 1.7-2.7L13.7 3.8a2 2 0 0 0-3.4 0Z" />
                                </svg>

                                <span class="hidden sm:inline">
                                    Active visit · Complete before adding another
                                </span>
                                <span class="sm:hidden">Active visit</span>
                            </span>

                            {{-- PENDING MAINTENANCE --}}
                            <span x-show="isPending && !hasActiveVisit" x-cloak
                                class="inline-flex max-w-full items-center gap-1.5 px-2.5 py-1.5 text-[11px] font-medium text-amber-800">

                                <svg class="h-3.5 w-3.5 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="9" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                                </svg>

                                <span class="hidden sm:inline">
                                    Maintenance not started · Start before registering a visit
                                </span>
                                <span class="sm:hidden">Not started</span>
                            </span>

                        @elseif($isPending)

                            {{-- MAINTENANCE NOT STARTED --}}
                            <span
                                class="inline-flex max-w-full items-center gap-1.5 px-2.5 py-1.5 text-[11px] font-medium text-amber-800"
                                title="Change maintenance status to In Progress before registering a visit">

                                <svg class="h-3.5 w-3.5 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="9" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                                </svg>

                                <span class="hidden sm:inline">
                                    Maintenance not started · Start before registering a visit
                                </span>
                                <span class="sm:hidden">Not started</span>
                            </span>

                        @endif

                    </div>
                </div>
            </div>


            <div class="space-y-6 p-4 sm:p-6">

                {{-- AJAX SUCCESS --}}
                <div x-show="successMessage" x-cloak x-transition.opacity.duration.200ms
                    class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
                    x-text="successMessage">
                </div>

                {{-- AJAX ERROR --}}
                <div x-show="errorMessage" x-cloak x-transition.opacity.duration.200ms
                    class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" x-text="errorMessage">
                </div>

                {{-- REGISTER NEW VISIT --}}

                <div x-show="canUpdate && isInProgress && !hasActiveVisit" x-cloak x-transition.opacity.duration.200ms>

                    <div class="rounded-xl border border-dashed border-indigo-200 bg-indigo-50/40 p-4 sm:p-5">

                        <div class="mb-4 flex items-start gap-3">
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-indigo-600 shadow-sm">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                                </svg>
                            </div>

                            <div>
                                <h3 class="text-sm font-semibold text-gray-900">
                                    Register a new visit
                                </h3>
                                <p class="mt-1 text-xs leading-relaxed text-gray-500">
                                    Start another inspection or repair session for this maintenance report.
                                </p>
                            </div>
                        </div>

                        <form id="register-visit-form" method="POST"
                            action="{{ route('maintenance.visits.store', $maintenance) }}"
                            @submit.prevent="registerVisit($event)" class="space-y-3">

                            @csrf

                            {{-- INITIAL REMARKS --}}
                            <div>
                                <label for="visit_remarks" class="mb-1.5 block text-sm font-medium text-gray-700">
                                    Initial visit remarks
                                    <span class="font-normal text-gray-400">(Optional)</span>
                                </label>

                                <textarea name="remarks" id="visit_remarks" rows="4" maxlength="2000"
                                    placeholder="Describe the purpose of this visit..."
                                    class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('remarks') }}</textarea>
                            </div>

                            {{-- AJAX ERROR --}}
                            <div x-show="errorMessage" x-cloak
                                class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
                                x-text="errorMessage">
                            </div>

                            {{-- REGISTER BUTTON --}}
                            <div class="flex justify-end">
                                <button type="submit" :disabled="submittingVisit"
                                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5
                                                   text-sm font-semibold text-white shadow-sm transition
                                                   hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60
                                                   focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">

                                    <svg x-show="!submittingVisit" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                                    </svg>

                                    <svg x-show="submittingVisit" x-cloak class="h-4 w-4 animate-spin" fill="none"
                                        viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"
                                            opacity=".25" />
                                        <path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor" stroke-width="4" />
                                    </svg>

                                    <span x-text="submittingVisit ? 'Registering...' : 'Register Visit'">
                                        Register Visit
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <div x-show="!isPending && !isInProgress" x-cloak class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                    <p class="text-sm font-medium text-gray-800">
                        Visit registration unavailable
                    </p>
                    <p class="mt-1 text-sm text-gray-600">
                        New visits cannot be registered because this maintenance report is
                        {{ $isCompleted ? 'completed' : 'cancelled' }}.
                    </p>
                </div>

                {{-- VISIT HISTORY --}}

                <div>
                    <div class="mb-4">
                        <h3 class="text-md font-semibold text-gray-900">
                            Visit History
                        </h3>
                        <p class="mt-1 text-xs text-gray-500">
                            Inspection and repair records for this maintenance report.
                        </p>
                    </div>

                    <div id="visit-history-list" class="space-y-4">

                        @forelse($maintenance->visits as $visit)

                            @include('maintenance.partials.visit-card', [
                                'maintenance' => $maintenance,
                                'visit' => $visit,
                                'parts' => $parts,
                                'canUpdate' => $canUpdate,
                                'isInProgress' => $isInProgress,
                            ])

                        @empty

                            <div id="visit-empty-state"
                                class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-5 py-10 text-center">

                                <div
                                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-white text-gray-400 shadow-sm">
                                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1Z" />
                                    </svg>
                                </div>

                                <h4 class="mt-3 text-sm font-semibold text-gray-800">
                                    No maintenance visits yet
                                </h4>

                                <p class="mx-auto mt-1 max-w-sm text-sm leading-relaxed text-gray-500">
                                    Register the first visit to begin recording inspections, repair activities, and spare parts.
                                </p>
                            </div>

                        @endforelse

                    </div>
                </div>

            </div>
        </section>

        {{-- COST SUMMARY --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

            {{-- Cost breakdown --}}
            <div x-data="{
                partsTotal: @js((float) $partsTotal),
                laborCost: @js((float) $laborCost),
                otherCost: @js((float) $otherCost),

                get totalCost() {
                    return this.partsTotal + this.laborCost + this.otherCost;
                },

                formatCost(value) {
                    return Number(value).toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                },

                updatePartsCost(event) {
                    const delta = Number(event.detail?.delta ?? 0);

                    if (!Number.isFinite(delta)) return;

                    this.partsTotal = Math.max(0, this.partsTotal + delta);
                }
            }" @maintenance-part-cost-changed.window="updatePartsCost($event)" class="rounded-xl bg-white p-6 shadow-sm">

                <h2 class="text-lg font-semibold text-gray-900">
                    Cost Summary
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Total maintenance cost breakdown.
                </p>

                <div class="mt-6 space-y-4">

                    {{-- Parts --}}
                    <div class="flex items-center justify-between">
                        <span class="text-gray-500">Parts</span>

                        <span class="font-medium text-gray-900 tabular-nums" x-text="'$' + formatCost(partsTotal)">
                            ${{ number_format($partsTotal, 2) }}
                        </span>
                    </div>

                    {{-- Labor --}}
                    <div class="flex items-center justify-between">
                        <span class="text-gray-500">Labor</span>

                        <span class="font-medium text-gray-900 tabular-nums" x-text="'$' + formatCost(laborCost)">
                            ${{ number_format($laborCost, 2) }}
                        </span>
                    </div>

                    {{-- Other --}}
                    <div class="flex items-center justify-between">
                        <span class="text-gray-500">Other</span>

                        <span class="font-medium text-gray-900 tabular-nums" x-text="'$' + formatCost(otherCost)">
                            ${{ number_format($otherCost, 2) }}
                        </span>
                    </div>

                    {{-- Total --}}
                    <div class="flex items-center justify-between border-t border-gray-200 pt-4">
                        <span class="font-semibold text-gray-900">
                            Total
                        </span>

                        <span class="text-2xl font-bold text-gray-900 tabular-nums" x-text="'$' + formatCost(totalCost)">
                            ${{ number_format($totalCost, 2) }}
                        </span>
                    </div>

                </div>
            </div>

            {{-- Service kilometers --}}
            <div class="rounded-xl bg-white p-6 shadow-sm">

                <h2 class="text-lg font-semibold text-gray-900">
                    Service Information
                </h2>

                <div class="mt-5 space-y-4">
                    <div>
                        <p class="text-sm text-gray-500">
                            Vehicle Current Kilometers
                        </p>

                        <p class="mt-1 text-xl font-semibold text-gray-900">
                            {{ $maintenance->vehicle?->current_kilometers !== null
        ? number_format($maintenance->vehicle->current_kilometers) . ' km'
        : '-' }}
                        </p>
                    </div>
                </div>
            </div>

        </div>
        {{-- GENERAL ATTACHMENTS --}}
        @php
            $generalAttachments = $maintenance->attachments
                ->whereNull('maintenance_visit_id');
        @endphp

        @if($generalAttachments->isNotEmpty())
            <div class="mt-6 rounded-xl border border-gray-200 bg-white p-5">

                <h3 class="text-sm font-semibold text-gray-900">
                    General Attachments
                </h3>

                <p class="mt-1 text-xs text-gray-500">
                    Previously uploaded files not assigned to a specific visit.
                </p>

                <div class="mt-4 space-y-3">
                    @foreach($generalAttachments as $attachment)
                        <div class="flex items-center justify-between gap-3 border-b border-gray-100 pb-3 last:border-0 last:pb-0">

                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-gray-800">
                                    {{ $attachment->file_name }}
                                </p>

                                <p class="mt-1 text-xs text-gray-500">
                                    {{ str($attachment->attachment_type ?? 'other')->title() }}
                                    ·
                                    {{ number_format(($attachment->file_size ?? 0) / 1024, 1) }} KB
                                </p>
                            </div>

                            <a href="{{ asset('storage/' . $attachment->file_path) }}" target="_blank" rel="noopener noreferrer"
                                class="shrink-0 text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                                View
                            </a>

                        </div>
                    @endforeach
                </div>

            </div>
        @endif

    </div>


    {{--ACTIVITY HISTORY --}}

    <div class="rounded-xl bg-white p-6 shadow-sm mt-5">

        <h2 class="text-lg font-semibold text-gray-900">
            Activity History
        </h2>

        <p class="mt-1 text-sm text-gray-500">
            Record of changes made to this maintenance.
        </p>


        <div class="mt-6 space-y-5">

            @forelse($maintenance->audits as $audit)

                <div class="flex gap-4">

                    {{-- Icon / timeline --}}

                    <div class="flex flex-col items-center">

                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    @if($audit->action === 'created')
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        bg-green-50 text-green-700
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    @elseif($audit->action === 'status_changed')
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        bg-blue-50 text-blue-700
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    @else
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        bg-gray-100 text-gray-600
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    @endif">

                            @if($audit->action === 'created')

                                {{-- Created: Plus icon --}}
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                                </svg>

                            @elseif($audit->action === 'status_changed')

                                {{-- Status changed: Refresh icon --}}
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h5M20 20v-5h-5" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M5.64 15A7 7 0 0018.36 18M18.36 9A7 7 0 005.64 6" />
                                </svg>

                            @else

                                {{-- Updated: Pencil icon --}}
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M16.862 4.487l2.651 2.651M4 20l4.5-1 11.2-11.2a1.875 1.875 0 00-2.65-2.65L5.85 16.35 4 20z" />
                                </svg>

                            @endif

                        </div>


                        @unless($loop->last)

                            <div class="mt-2 h-full w-px bg-gray-200"></div>

                        @endunless

                    </div>


                    {{-- Audit information --}}

                    <div class="pb-5">

                        <p class="font-medium text-gray-900">

                            {{ str($audit->action)
                ->replace('_', ' ')
                ->title()
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            }}

                        </p>


                        {{-- Status transition --}}

                        @if($audit->old_status && $audit->new_status)

                                <p class="mt-1 text-sm text-gray-600">

                                    {{ str($audit->old_status)
                            ->replace('_', ' ')
                            ->title()
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        }}

                                    →

                                    {{ str($audit->new_status)
                            ->replace('_', ' ')
                            ->title()
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        }}

                                </p>

                        @endif


                        {{-- Description --}}

                        @if($audit->description)

                            <p class="mt-1 text-sm text-gray-500">
                                {{ $audit->description }}
                            </p>

                        @endif


                        {{-- User and time --}}

                        <p class="mt-2 text-xs text-gray-400">

                            {{ $audit->user?->name ?? 'System' }}

                            ·

                            {{ $audit->created_at
                ? $audit->created_at->format('d M Y, H:i')
                : '-'
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            }}

                        </p>

                    </div>

                </div>

            @empty

                <p class="text-sm text-gray-500">
                    No activity history available.
                </p>

            @endforelse

        </div>

    </div>


    </div>

@endsection

<script>

    function maintenanceVisits(config) {
        return {
            visitCount: config.visitCount,
            hasActiveVisit: config.hasActiveVisit,
            isPending: config.isPending,
            canUpdate: config.canUpdate,
            isInProgress: config.isInProgress,
            isCompleted: config.isCompleted,

            submittingVisit: false,
            completingVisit: false,

            errorMessage: '',
            successMessage: '',

            async registerVisit(event) {
                const form = event.target;

                if (this.submittingVisit || this.hasActiveVisit) return;

                this.submittingVisit = true;
                this.errorMessage = '';
                this.successMessage = '';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    const result = await response.json();

                    if (!response.ok) {
                        if (response.status === 422 && result.errors) {
                            this.errorMessage = Object.values(result.errors)
                                .flat()
                                .join(' ');
                        } else {
                            this.errorMessage =
                                result.message || 'Unable to register visit.';
                        }

                        return;
                    }

                    if (!result.success || !result.visit_html) {
                        throw new Error('The server did not return the new visit card.');
                    }

                    const history = document.getElementById('visit-history-list');

                    if (!history) {
                        throw new Error('Visit history container was not found.');
                    }

                    // Remove the empty state if this is the first visit.
                    document.getElementById('visit-empty-state')?.remove();

                    // Insert the complete Blade-rendered visit card.
                    history.insertAdjacentHTML('beforeend', result.visit_html);

                    // Update the header.
                    this.visitCount++;
                    this.hasActiveVisit = true;

                    // Clear the remarks.
                    form.reset();

                    this.successMessage = result.message;

                    // Notify other components if needed.
                    window.dispatchEvent(new CustomEvent('maintenance-visit-created', {
                        detail: result.visit
                    }));

                } catch (error) {
                    this.errorMessage =
                        error.message || 'Something went wrong. Please try again.';

                    console.error('Register visit error:', error);

                } finally {
                    this.submittingVisit = false;
                }
            },

            async completeVisit(button) {
                if (this.completingVisit) return;

                if (!confirm('Are you sure you want to complete this visit?')) {
                    return;
                }

                const card = button.closest('[id^="maintenance-visit-"]');

                if (!card) return;

                const url = button.dataset.url;
                const csrf = button.dataset.csrf;
                const label = button.querySelector('[data-button-label]');

                this.completingVisit = true;

                button.disabled = true;

                if (label) {
                    label.textContent = 'Completing...';
                }

                this.errorMessage = '';
                this.successMessage = '';

                try {
                    const response = await fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrf,
                        },
                    });

                    const result = await response.json();

                    if (!response.ok) {
                        if (response.status === 422 && result.errors) {
                            this.errorMessage = Object.values(result.errors)
                                .flat()
                                .join(' ');
                        } else {
                            this.errorMessage =
                                result.message || 'Unable to complete visit.';
                        }

                        return;
                    }

                    if (!result.success || !result.visit_html) {
                        throw new Error('The server did not return the updated visit card.');
                    }

                    // Replace only the completed visit card.
                    card.outerHTML = result.visit_html;

                    // Update the section state.
                    this.hasActiveVisit = false;

                    this.successMessage = result.message;

                    window.dispatchEvent(new CustomEvent('maintenance-visit-completed', {
                        detail: result.visit
                    }));

                } catch (error) {
                    this.errorMessage =
                        error.message || 'Something went wrong. Please try again.';

                    console.error('Complete visit error:', error);

                } finally {
                    this.completingVisit = false;

                    // Restore the button if the request failed.
                    // On success, the original card has already been replaced.
                    if (button.isConnected) {
                        button.disabled = false;

                        if (label) {
                            label.textContent = 'Complete Visit';
                        }
                    }
                }
            },
        };
    }
</script>