{{-- VISIT CARD Alpine state belongs to the whole card. --}}
@php
    $isActiveVisit = $visit->status === 'in_progress';
    $visitIsCompleted = $visit->status === 'completed';
    $visitIsPending = $visit->status === 'pending';

    // Visit summary counts
    $visitDefectCount = $visit->recordDefects->count();

    $visitRepairCount = $visit->repairWorks->count();

    $visitPartCount = $visit->repairWorks->sum(fn($repairWork) => $repairWork->maintenanceParts->count());

    // Permissions
    $canManageVisit = $canUpdate && $isInProgress && $isActiveVisit;
@endphp

<article id="maintenance-visit-{{ $visit->id }}" x-data="{ expanded: @js($isActiveVisit) }"
    class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition hover:border-gray-300">

    {{-- VISIT HEADER --}}
    <div class="flex flex-col gap-3 bg-gray-50/70 px-4 py-4 sm:px-5">

        <div class="flex items-start justify-between gap-3">

            {{-- CLICKABLE VISIT SUMMARY --}}
            <button type="button" @click="expanded = !expanded" :aria-expanded="expanded.toString()"
                class="flex min-w-0 flex-1 items-start gap-3 text-left">
                <div @class([
                    'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl',
                    'bg-green-100 text-green-700' => $visitIsCompleted,
                    'bg-blue-100 text-blue-700' => $isActiveVisit,
                    'bg-gray-100 text-gray-600' => !$visitIsCompleted && !$isActiveVisit,
                ])>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1Z" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h4 class="text-sm font-bold text-gray-900">
                            Visit #{{ $visit->visit_number }}
                        </h4>

                        <span @class([
                            'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-blue-100 text-blue-700' => $isActiveVisit,
                            'bg-green-100 text-green-700' => $visitIsCompleted,
                            'bg-gray-100 text-gray-600' => !$isActiveVisit && !$visitIsCompleted,
                        ])>
                            {{ str($visit->status)->replace('_', ' ')->title() }}
                        </span>
                    </div>

                    <p class="mt-1 text-xs text-gray-500">
                        Started ·
                        {{ $visit->started_at?->format('d M Y, h:i A') ?? 'Date unavailable' }}
                        &ensp; Technician · {{ $visit->technician?->name ?? 'Not assigned' }}
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Remarks: {{ $visit->remarks ?: 'No remarks' }}
                    </p>

                    <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-xs text-gray-500">
                        <span>
                            {{ $visitDefectCount }}
                            {{ \Illuminate\Support\Str::plural('defect', $visitDefectCount) }}
                        </span>
                        <span>
                            {{ $visitRepairCount }}
                            {{ \Illuminate\Support\Str::plural('repair activity', $visitRepairCount) }}
                        </span>
                        <span>
                            {{ $visitPartCount }}
                            {{ \Illuminate\Support\Str::plural('spare part', $visitPartCount) }}
                        </span>
                    </div>
                </div>

                <!-- <svg class="mt-2 h-5 w-5 shrink-0 text-gray-400 transition-transform duration-200"
                                                        :class="expanded ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7" />
                                                    </svg> -->
            </button>

            {{-- COMPLETE VISIT: OUTSIDE COLLAPSE BUTTON --}}
            @if ($canManageVisit)
                <div class="shrink-0">
                    <button type="button" data-complete-visit data-csrf="{{ csrf_token() }}"
                        @click="$dispatch('complete-visit', { button: $el })"
                        data-url="{{ route('maintenance.visits.complete', [
                            'maintenance' => $maintenance,
                            'visit' => $visit,
                        ]) }}"
                        class="group inline-flex items-center gap-1.5 rounded-full
                                                                                                                                           bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700
                                                                                                                                           ring-1 ring-inset ring-green-200
                                                                                                                                           transition hover:bg-green-100 hover:shadow-sm
                                                                                                                                           disabled:cursor-not-allowed disabled:opacity-60">

                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>

                        <span data-button-label>Complete Visit</span>

                        <svg class="h-3.5 w-3.5 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                        </svg>
                    </button>
                </div>
            @endif

        </div>
    </div>


    {{--
    VISIT DETAILS
    --}}

    <div x-cloak x-show="expanded" x-collapse>
        <div class="space-y-6 border-t border-gray-100 p-4 sm:p-5">

            @php
                // Get defects assigned to this specific visit.
                // Do not filter by repair_outcome here.
                // Resolved defects must remain visible in their visit history.
                $visitDefects = $visit->recordDefects;

                $allDefectIds = $visitDefects->pluck('id')->all();
            @endphp

            <div class="pt-1" x-data="{
                openDefects: @js($allDefectIds),
                allDefectIds: @js($allDefectIds),
            
                toggleAll() {
                    this.openDefects =
                        this.openDefects.length === this.allDefectIds.length ? [] : [...this.allDefectIds];
                },
            
                toggleDefect(id) {
                    this.openDefects = this.openDefects.includes(id) ?
                        this.openDefects.filter(item => item !== id) : [...this.openDefects, id];
                },
            
                isOpen(id) {
                    return this.openDefects.includes(id);
                }
            }">

                {{-- DEFECT SECTION HEADER --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">
                            Defects & Repair Activities
                        </h3>
                        <p class="mt-1 text-xs leading-relaxed text-gray-500">
                            Review defects and record the repair work and spare parts used during
                            this visit.
                        </p>
                    </div>

                    @if ($allDefectIds)
                        <button type="button" @click="toggleAll()"
                            :aria-label="openDefects.length === allDefectIds.length ? 'Collapse all defects' : 'Expand all defects'"
                            :title="openDefects.length === allDefectIds.length ? 'Collapse all' : 'Expand all'"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-full
                                                                                                               border border-transparent bg-transparent text-gray-500
                                                                                                               transition-all duration-200
                                                                                                               hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600
                                                                                                               active:scale-95 focus:outline-none">

                            <svg class="h-6 w-6 transition-transform duration-200"
                                :class="openDefects.length === allDefectIds.length ? 'rotate-180' : ''" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m7 10 5 5 5-5" />
                            </svg>
                        </button>
                    @endif
                </div>


                {{-- NO DEFECTS --}}
                @if ($visitDefects->isEmpty())
                    <div class="mt-4 rounded-xl border border-dashed border-gray-300 bg-gray-50 px-5 py-8 text-center">
                        <p class="text-sm font-semibold text-gray-800">
                            No defects recorded
                        </p>
                        <p class="mt-1 text-xs text-gray-500">
                            No defects are associated with this maintenance report.
                        </p>
                    </div>
                @else
                    {{-- EACH DEFECT --}}
                    <div class="mt-4 space-y-3">

                        @foreach ($visitDefects as $recordDefect)
                            @php
                                $defectId = $recordDefect->id;
                                $assetDefect = $recordDefect->assetDefect;
                                $defectTypeName = $assetDefect?->defectType?->name ?? 'Unknown defect';

                                $visitRepairWorks = $recordDefect->repairWorks->where(
                                    'maintenance_visit_id',
                                    $visit->id,
                                );

                                $repairWorkCount = $visitRepairWorks->count();

                                $sparePartCount = $visitRepairWorks->sum(fn($work) => $work->maintenanceParts->count());
                            @endphp


                            {{-- DEFECT CARD --}}
                            <div x-data="{
                                outcome: @js($recordDefect->repair_outcome ?? 'in_progress'),
                                outcomeRemarks: @js($recordDefect->outcome_remarks ?? ''),
                            
                                selectedOutcome: null,
                                modalOpen: false,
                                saving: false,
                                errorMessage: '',
                            
                                canManageVisit: @js($canManageVisit),
                            
                                get canManageRepairActivity() {
                                    return this.canManageVisit && this.outcome !== 'resolved';
                                },
                            
                                outcomeUrl: @js(route('maintenance.visits.defects.outcome', [$maintenance, $visit, $recordDefect])),
                            
                                csrf: @js(csrf_token()),
                            
                                get outcomeLabel() {
                                    return {
                                        in_progress: 'In Progress',
                                        resolved: 'Resolved',
                                        unable_to_repair: 'Unable to Repair',
                                        deferred: 'Deferred',
                                    } [this.outcome] ?? 'In Progress';
                                },
                            
                                get outcomeClass() {
                                    return {
                                        in_progress: 'bg-blue-50 text-blue-700 ring-blue-200',
                                        resolved: 'bg-green-50 text-green-700 ring-green-200',
                                        unable_to_repair: 'bg-red-50 text-red-700 ring-red-200',
                                        deferred: 'bg-amber-50 text-amber-700 ring-amber-200',
                                    } [this.outcome] ?? 'bg-blue-50 text-blue-700 ring-blue-200';
                                },
                            
                                async saveOutcome() {
                                    if (!this.selectedOutcome || this.saving) return;
                            
                                    this.saving = true;
                                    this.errorMessage = '';
                            
                                    try {
                                        const response = await fetch(this.outcomeUrl, {
                                            method: 'PATCH',
                                            headers: {
                                                'Accept': 'application/json',
                                                'Content-Type': 'application/json',
                                                'X-CSRF-TOKEN': this.csrf,
                                                'X-Requested-With': 'XMLHttpRequest',
                                            },
                                            body: JSON.stringify({
                                                repair_outcome: this.selectedOutcome,
                                                outcome_remarks: this.outcomeRemarks,
                                            }),
                                        });
                            
                                        const data = await response.json();
                            
                                        if (!response.ok) {
                                            const validationMessage = data.errors ?
                                                Object.values(data.errors).flat()[0] :
                                                null;
                            
                                            throw new Error(
                                                validationMessage ||
                                                data.message ||
                                                'Unable to update the defect outcome.'
                                            );
                                        }
                            
                                        this.outcome = data.repair_outcome;
                                        this.outcomeRemarks = data.outcome_remarks ?? '';
                                        this.modalOpen = false;
                                        this.selectedOutcome = null;
                            
                                    } catch (error) {
                                        this.errorMessage = error.message || 'Something went wrong.';
                                    } finally {
                                        this.saving = false;
                                    }
                                }
                            }">
                                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">

                                    {{-- DEFECT HEADER --}}
                                    <div class="flex items-center justify-between gap-3 p-4">

                                        {{-- DEFECT INFORMATION / EXPAND --}}
                                        <button type="button" @click="toggleDefect(@js($defectId))"
                                            :aria-expanded="isOpen(@js($defectId)).toString()"
                                            class="flex min-w-0 flex-1 items-center gap-3 text-left">

                                            <div
                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M12 9v4m0 4h.01M10.3 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.7 3.86a2 2 0 0 0-3.4 0Z" />
                                                </svg>
                                            </div>

                                            <div class="min-w-0 flex-1">

                                                <p
                                                    class="truncate text-sm font-semibold leading-5 text-gray-900 sm:text-[15px]">
                                                    <span
                                                        class="font-medium text-gray-500">{{ $defectTypeName }}</span>
                                                    <span class="mx-1.5 text-gray-300">·</span>
                                                    <span>{{ $recordDefect->assetDefect?->title ?? 'Unnamed Defect' }}</span>
                                                </p>

                                                <p class="mt-1 text-xs text-gray-500">
                                                    {{ $repairWorkCount }}
                                                    {{ \Illuminate\Support\Str::plural('repair activity', $repairWorkCount) }}
                                                    <span class="mx-1">·</span>
                                                    {{ $sparePartCount }}
                                                    {{ \Illuminate\Support\Str::plural('spare part', $sparePartCount) }}
                                                </p>

                                            </div>

                                            <!-- <svg class="h-5 w-5 shrink-0 text-gray-400 transition-transform duration-200"
                                                                                                                                                                                                                                                :class="isOpen
                                                                                                                                                                                                                                                    (
                                                                                                                                                                                                                                                        @js($defectId)) ?
                                                                                                                                                                                                                                                    'rotate-180' :
                                                                                                                                                                                                                                                    ''"
                                                                                                                                                                                                                                                fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                                                                                                                                                                                                                stroke-width="2">
                                                                                                                                                                                                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                                                                                                                                                                                                    d="m19 9-7 7-7-7" />
                                                                                                                                                                                                                                            </svg> -->

                                        </button>

                                        {{-- DEFECT OUTCOME BADGE --}}
                                        @if ($canManageVisit)
                                            <button type="button" x-show="outcome !== 'resolved'"
                                                @click="modalOpen = true; selectedOutcome = null; errorMessage = ''"
                                                class="group inline-flex shrink-0 items-center gap-1.5 rounded-full
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       px-3 py-1.5 text-xs font-semibold ring-1 ring-inset
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       transition hover:shadow-sm"
                                                :class="outcomeClass" title="Click to update defect outcome">
                                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>

                                                <span x-text="outcomeLabel"></span>

                                                <svg class="h-3.5 w-3.5 opacity-60 transition group-hover:opacity-100"
                                                    fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                    stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m16.862 4.487 1.687-1.687a2.1 2.1 0 0 1 2.97 2.97l-1.687 1.687M16.862 4.487 7.5 13.85V17h3.15l9.182-9.182M16.862 4.487 19.832 7.46" />
                                                </svg>
                                            </button>
                                        @endif

                                        {{-- READ-ONLY STATUS --}}
                                        <span x-show="outcome === 'resolved' || @js(!$canManageVisit)" x-cloak
                                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5
                                                                                                                                                                                                                                                                                                                                                                                                                                                               text-xs font-semibold ring-1 ring-inset"
                                            :class="outcomeClass">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                            <span x-text="outcomeLabel"></span>
                                        </span>

                                    </div>


                                    {{-- DEFECT CONTENT --}}
                                    <div x-cloak x-show="isOpen(@js($defectId))" x-collapse
                                        class="border-t border-gray-100 bg-gray-50/60 p-3 sm:p-4">


                                        {{-- DEFECT OUTCOME | UPDATE Maintenance DEFECT STATE --}}



                                        {{-- REPAIR ACTIVITY --}}

                                        @include('maintenance.partials.repair-activities', [
                                            'maintenance' => $maintenance,
                                            'visit' => $visit,
                                            'recordDefect' => $recordDefect,
                                            'visitRepairWorks' => $visitRepairWorks,
                                            'parts' => $parts,
                                            'canManageVisit' => $canManageVisit,
                                        ])

                                    </div>
                                </div>
                                {{-- DEFECT OUTCOME MODAL --}}
                                @if ($canManageVisit)
                                    <template x-teleport="body">
                                        <div x-cloak x-show="modalOpen" x-transition.opacity.duration.200ms
                                            @keydown.escape.window="if (!saving) modalOpen = false"
                                            class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto p-4"
                                            role="dialog" aria-modal="true" aria-labelledby="defect-outcome-title">

                                            {{-- BACKDROP --}}
                                            <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm"
                                                @click="if (!saving) modalOpen = false"></div>

                                            {{-- MODAL CONTENT --}}
                                            <div x-show="modalOpen"
                                                x-transition:enter="transition ease-out duration-200"
                                                x-transition:enter-start="translate-y-3 scale-95 opacity-0"
                                                x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                                                x-transition:leave="transition ease-in duration-150"
                                                x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                                                x-transition:leave-end="translate-y-3 scale-95 opacity-0"
                                                class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl"
                                                @click.stop>

                                                {{-- HEADER --}}
                                                <div
                                                    class="flex items-start justify-between border-b border-gray-100 px-5 py-4 sm:px-6">

                                                    <div>
                                                        <div class="flex items-center gap-2">
                                                            <div
                                                                class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                                                <svg class="h-5 w-5" fill="none"
                                                                    viewBox="0 0 24 24" stroke="currentColor"
                                                                    stroke-width="1.8">
                                                                    <path stroke-linecap="round"
                                                                        stroke-linejoin="round"
                                                                        d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                                </svg>
                                                            </div>

                                                            <h3 id="defect-outcome-title"
                                                                class="text-base font-bold text-gray-900">
                                                                Update Defect Outcome
                                                            </h3>
                                                        </div>

                                                        <p class="mt-2 text-sm text-gray-500">
                                                            Select the outcome of this defect for the current visit.
                                                        </p>
                                                    </div>

                                                    <button type="button" @click="if (!saving) modalOpen = false"
                                                        class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                                                        aria-label="Close modal">
                                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                                            stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="M6 18 18 6M6 6l12 12" />
                                                        </svg>
                                                    </button>

                                                </div>

                                                {{-- BODY --}}
                                                <div class="space-y-5 px-5 py-5 sm:px-6">

                                                    {{-- CURRENT STATUS --}}
                                                    <div
                                                        class="flex items-center justify-between rounded-lg bg-blue-50 px-3 py-2.5">
                                                        <span class="text-xs font-medium text-blue-800">
                                                            Current outcome
                                                        </span>

                                                        <span
                                                            class="inline-flex items-center gap-1.5 text-xs font-semibold"
                                                            :class="outcomeClass">

                                                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>

                                                            <span x-text="outcomeLabel"></span>
                                                        </span>
                                                    </div>

                                                    {{-- OUTCOME OPTIONS --}}
                                                    <div>
                                                        <label class="mb-3 block text-sm font-semibold text-gray-800">
                                                            Select final outcome
                                                            <span class="text-red-500">*</span>
                                                        </label>

                                                        <div class="space-y-3">

                                                            {{-- RESOLVED --}}
                                                            <button type="button"
                                                                @click="selectedOutcome = 'resolved'"
                                                                :aria-pressed="selectedOutcome === 'resolved'"
                                                                :class="selectedOutcome === 'resolved'
                                                                    ?
                                                                    'border-green-500 bg-green-50 ring-2 ring-green-100' :
                                                                    'border-gray-200 bg-white hover:border-green-300 hover:bg-green-50/40'"
                                                                class="flex w-full items-start gap-3 rounded-xl border p-4 text-left transition">
                                                                <div
                                                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-green-100 text-green-700">
                                                                    <svg class="h-5 w-5" fill="none"
                                                                        viewBox="0 0 24 24" stroke="currentColor"
                                                                        stroke-width="2">
                                                                        <path stroke-linecap="round"
                                                                            stroke-linejoin="round"
                                                                            d="m5 12 4 4L19 6" />
                                                                    </svg>
                                                                </div>

                                                                <div class="min-w-0 flex-1">
                                                                    <p class="text-sm font-semibold text-gray-900">
                                                                        Resolved
                                                                    </p>
                                                                    <p
                                                                        class="mt-1 text-xs leading-relaxed text-gray-500">
                                                                        Defect successfully fixed.
                                                                    </p>
                                                                </div>

                                                                <span x-show="selectedOutcome === 'resolved'"
                                                                    class="text-green-600">
                                                                    <svg class="h-5 w-5" fill="none"
                                                                        viewBox="0 0 24 24" stroke="currentColor"
                                                                        stroke-width="2">
                                                                        <path stroke-linecap="round"
                                                                            stroke-linejoin="round"
                                                                            d="m5 12 4 4L19 6" />
                                                                    </svg>
                                                                </span>
                                                            </button>

                                                            {{-- DEFERRED --}}
                                                            <button type="button"
                                                                @click="selectedOutcome = 'deferred'"
                                                                :aria-pressed="selectedOutcome === 'deferred'"
                                                                :class="selectedOutcome === 'deferred'
                                                                    ?
                                                                    'border-amber-500 bg-amber-50 ring-2 ring-amber-100' :
                                                                    'border-gray-200 bg-white hover:border-amber-300 hover:bg-amber-50/40'"
                                                                class="flex w-full items-start gap-3 rounded-xl border p-4 text-left transition">

                                                                <div
                                                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                                                                    <svg class="h-5 w-5" fill="none"
                                                                        viewBox="0 0 24 24" stroke="currentColor"
                                                                        stroke-width="1.8">
                                                                        <path stroke-linecap="round"
                                                                            stroke-linejoin="round"
                                                                            d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                                    </svg>
                                                                </div>

                                                                <div class="min-w-0 flex-1">
                                                                    <p class="text-sm font-semibold text-gray-900">
                                                                        Deferred
                                                                    </p>

                                                                    <p
                                                                        class="mt-1 text-xs leading-relaxed text-gray-500">
                                                                        Repair postponed. The vehicle may continue
                                                                        operating
                                                                        temporarily
                                                                        under an approved operational decision.
                                                                    </p>
                                                                </div>

                                                                <span x-show="selectedOutcome === 'deferred'"
                                                                    class="text-amber-600">
                                                                    <svg class="h-5 w-5" fill="none"
                                                                        viewBox="0 0 24 24" stroke="currentColor"
                                                                        stroke-width="2">
                                                                        <path stroke-linecap="round"
                                                                            stroke-linejoin="round"
                                                                            d="m5 12 4 4L19 6" />
                                                                    </svg>
                                                                </span>
                                                            </button>

                                                            {{-- UNABLE TO REPAIR --}}
                                                            <button type="button"
                                                                @click="selectedOutcome = 'unable_to_repair'"
                                                                :aria-pressed="selectedOutcome === 'unable_to_repair'"
                                                                :class="selectedOutcome === 'unable_to_repair'
                                                                    ?
                                                                    'border-red-500 bg-red-50 ring-2 ring-red-100' :
                                                                    'border-gray-200 bg-white hover:border-red-300 hover:bg-red-50/40'"
                                                                class="flex w-full items-start gap-3 rounded-xl border p-4 text-left transition">
                                                                <div
                                                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-700">
                                                                    <svg class="h-5 w-5" fill="none"
                                                                        viewBox="0 0 24 24" stroke="currentColor"
                                                                        stroke-width="1.8">
                                                                        <path stroke-linecap="round"
                                                                            stroke-linejoin="round"
                                                                            d="M12 9v4m0 4h.01M10.3 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.7 3.86a2 2 0 0 0-3.4 0Z" />
                                                                    </svg>
                                                                </div>

                                                                <div class="min-w-0 flex-1">
                                                                    <p class="text-sm font-semibold text-gray-900">
                                                                        Unable to Repair
                                                                    </p>
                                                                    <p
                                                                        class="mt-1 text-xs leading-relaxed text-gray-500">
                                                                        Further action required.
                                                                    </p>
                                                                </div>

                                                                <span x-show="selectedOutcome === 'unable_to_repair'"
                                                                    class="text-red-600">
                                                                    <svg class="h-5 w-5" fill="none"
                                                                        viewBox="0 0 24 24" stroke="currentColor"
                                                                        stroke-width="2">
                                                                        <path stroke-linecap="round"
                                                                            stroke-linejoin="round"
                                                                            d="m5 12 4 4L19 6" />
                                                                    </svg>
                                                                </span>
                                                            </button>

                                                        </div>
                                                    </div>

                                                    {{-- REMARKS --}}
                                                    <div>
                                                        <label
                                                            class="mb-1.5 block text-sm font-semibold text-gray-800">
                                                            Outcome Remarks
                                                            <span class="font-normal text-gray-400">(Optional)</span>
                                                        </label>

                                                        <textarea x-model="outcomeRemarks" rows="3" maxlength="2000"
                                                            placeholder="Describe the repair result or explain why further action is required..."
                                                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900
                                                                                                                                                                                                                                                                                                                                                                   placeholder:text-gray-400 focus:border-gray-500 focus:outline-none focus:ring-0"></textarea>

                                                        <p class="mt-1 text-right text-xs text-gray-400">
                                                            <span x-text="outcomeRemarks.length"></span>/2000
                                                        </p>
                                                    </div>

                                                </div>

                                                {{-- FOOTER --}}
                                                <div
                                                    class="flex flex-col-reverse gap-2 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">

                                                    <button type="button" @click="modalOpen = false"
                                                        :disabled="saving"
                                                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 disabled:opacity-50">
                                                        Cancel
                                                    </button>

                                                    <button type="button" @click="saveOutcome()"
                                                        :disabled="!selectedOutcome || saving"
                                                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                           text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                           focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                           disabled:cursor-not-allowed disabled:opacity-50">
                                                        <svg x-show="saving" class="h-4 w-4 animate-spin"
                                                            fill="none" viewBox="0 0 24 24">
                                                            <circle cx="12" cy="12" r="9"
                                                                stroke="currentColor" stroke-width="3"
                                                                class="opacity-25" />
                                                            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor"
                                                                stroke-width="3" />
                                                        </svg>

                                                        <span x-text="saving ? 'Saving...' : 'Save Outcome'"></span>
                                                    </button>

                                                </div>

                                            </div>
                                        </div>
                                    </template>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

            </div>

            {{-- VISIT-LEVEL INVENTORY ISSUE PANEL --}}
            @if ($canManageVisit)
                <div x-data="{
                    drafts: [],
                
                    preparing: false,
                    postingId: null,
                    error: '',
                    success: '',
                
                    prepareUrl: @js(route('maintenance.visits.inventory-issue.prepare', [$maintenance, $visit])),
                
                    async prepareDraft(event) {
                        if (this.preparing || this.postingId !== null) return;
                
                        this.preparing = true;
                        this.error = '';
                        this.success = '';
                        this.drafts = [];
                
                        try {
                            const response = await fetch(this.prepareUrl, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                                body: new FormData(event.target),
                            });
                
                            const result = await response.json();
                
                            if (!response.ok) {
                                const validationMessage = result.errors ?
                                    Object.values(result.errors).flat()[0] :
                                    null;
                
                                throw new Error(
                                    validationMessage ||
                                    result.message ||
                                    'Unable to prepare inventory issue drafts.'
                                );
                            }
                
                            // Expected response:
                            // result.transactions = [
                            //   {
                            //     id,
                            //     warehouse_id,
                            //     warehouse_name,
                            //     transaction_number,
                            //     status,
                            //     items: [],
                            //     post_url
                            //   }
                            // ]
                
                            this.drafts = result.transactions || [];
                
                            this.success = result.message ||
                                (
                                    this.drafts.length ?
                                    'Warehouse issue drafts prepared successfully.' :
                                    'There are no unissued company-owned spare parts to issue.'
                                );
                
                        } catch (error) {
                            this.error = error.message ||
                                'Unable to prepare inventory issue drafts.';
                
                        } finally {
                            this.preparing = false;
                        }
                    },
                
                    async postDraft(draft, event) {
                        if (
                            !draft.post_url ||
                            draft.status !== 'draft' ||
                            this.preparing ||
                            this.postingId !== null
                        ) {
                            return;
                        }
                
                        if (!confirm(
                                'Post the inventory issue for ' +
                                draft.warehouse_name +
                                '? Stock will be deducted from this warehouse.'
                            )) {
                            return;
                        }
                
                        this.postingId = draft.id;
                        this.error = '';
                        this.success = '';
                
                        try {
                            const response = await fetch(draft.post_url, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                                body: new FormData(event.target),
                            });
                
                            const result = await response.json();
                
                            if (!response.ok) {
                                const validationMessage = result.errors ?
                                    Object.values(result.errors).flat()[0] :
                                    null;
                
                                throw new Error(
                                    validationMessage ||
                                    result.message ||
                                    'Unable to post this warehouse issue.'
                                );
                            }
                
                            this.success = result.message ||
                                'Inventory issue posted successfully.';
                
                            // Refresh all repair activity rows, FIFO costs,
                            // and issued statuses.
                            window.location.reload();
                
                        } catch (error) {
                            this.error = error.message ||
                                'Unable to post this warehouse issue.';
                
                        } finally {
                            this.postingId = null;
                        }
                    },
                }" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">

                    {{-- HEADER --}}
                    <div class="flex items-start gap-3">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M20 7 12 3 4 7m16 0-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-bold text-gray-900">
                                Spare Parts Inventory Issues
                            </h3>

                            <p class="mt-1 text-xs leading-relaxed text-gray-500">
                                Prepare inventory issue drafts for all warehouses.
                                Company-owned spare parts are automatically grouped
                                according to their assigned warehouse.
                            </p>
                        </div>
                    </div>

                    {{-- FEEDBACK --}}
                    <div x-cloak x-show="error" x-text="error"
                        class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"></div>

                    <div x-cloak x-show="success" x-text="success"
                        class="mt-4 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-xs text-green-700">
                    </div>

                    {{-- PREPARE ALL WAREHOUSE DRAFTS --}}
                    <form method="POST" :action="prepareUrl" @submit.prevent="prepareDraft($event)"
                        class="mt-4">
                        @csrf

                        <button type="submit" :disabled="preparing || postingId !== null"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                            <svg x-show="preparing" x-cloak class="h-4 w-4 animate-spin" fill="none"
                                viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10"
                                    stroke="currentColor" stroke-width="4" />
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z" />
                            </svg>

                            <span
                                x-text="preparing
                    ? 'Preparing Warehouse Drafts...'
                    : 'Prepare / Refresh Inventory Issues'">
                            </span>
                        </button>
                    </form>

                    {{-- NO DRAFTS --}}
                    <div x-cloak x-show="!preparing && drafts.length === 0"
                        class="mt-4 rounded-lg border border-dashed border-gray-300 bg-gray-50 px-4 py-5 text-center">
                        <p class="text-sm font-semibold text-gray-700">
                            No inventory issue drafts
                        </p>

                        <p class="mt-1 text-xs leading-relaxed text-gray-500">
                            Prepare inventory issues to collect eligible unissued
                            company-owned spare parts from all warehouses.
                        </p>
                    </div>

                    {{-- WAREHOUSE DRAFTS --}}
                    <div x-show="drafts.length > 0" x-cloak class="mt-5 space-y-4">

                        <template x-for="draft in drafts" :key="draft.id">
                            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">

                                {{-- DRAFT HEADER --}}
                                <div class="flex flex-wrap items-center justify-between gap-3 bg-gray-50 px-4 py-3">

                                    <div class="min-w-0">
                                        <p class="text-xs font-medium text-gray-500">
                                            Source Warehouse
                                        </p>

                                        <p class="mt-1 text-sm font-bold text-gray-900" x-text="draft.warehouse_name">
                                        </p>

                                        <p class="mt-1 text-xs text-gray-500" x-text="draft.transaction_number"></p>
                                    </div>

                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                        :class="draft.status === 'posted' ?
                                            'bg-green-100 text-green-700' :
                                            'bg-amber-100 text-amber-700'"
                                        x-text="draft.status"></span>

                                </div>

                                {{-- DRAFT ITEMS --}}
                                <div class="overflow-x-auto">

                                    <table class="min-w-full divide-y divide-gray-100 text-left">

                                        <thead class="bg-white">
                                            <tr>
                                                <th class="px-4 py-2.5 text-xs font-semibold text-gray-600">
                                                    Spare Part
                                                </th>

                                                <th class="px-4 py-2.5 text-right text-xs font-semibold text-gray-600">
                                                    Quantity
                                                </th>
                                            </tr>
                                        </thead>

                                        <tbody class="divide-y divide-gray-100">

                                            <template x-for="item in (draft.items || [])" :key="item.id">
                                                <tr>
                                                    <td class="px-4 py-3">
                                                        <p class="text-xs font-medium text-gray-800"
                                                            x-text="item.part_name"></p>

                                                        <p x-show="item.part_code"
                                                            class="mt-0.5 text-xs text-gray-400"
                                                            x-text="item.part_code"></p>
                                                    </td>

                                                    <td class="whitespace-nowrap px-4 py-3 text-right text-xs text-gray-600"
                                                        x-text="Number(item.quantity).toFixed(3)"></td>
                                                </tr>
                                            </template>

                                            <tr x-show="!(draft.items || []).length">
                                                <td colspan="2"
                                                    class="px-4 py-5 text-center text-xs text-gray-500">
                                                    No items in this draft.
                                                </td>
                                            </tr>

                                        </tbody>
                                    </table>

                                </div>

                                {{-- DRAFT FOOTER --}}
                                <div
                                    class="flex flex-col gap-3 border-t border-gray-100 bg-gray-50/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">

                                    <div>
                                        <p x-show="draft.status === 'draft'" class="text-xs text-gray-500">
                                            Stock has not been deducted yet.
                                        </p>

                                        <p x-show="draft.status === 'posted'"
                                            class="text-xs font-semibold text-green-700">
                                            Stock deducted and FIFO costs recorded.
                                        </p>
                                    </div>

                                    {{-- POST THIS WAREHOUSE ONLY --}}
                                    <form method="POST" :action="draft.post_url"
                                        @submit.prevent="postDraft(draft, $event)">
                                        @csrf

                                        <button x-show="draft.status === 'draft'" type="submit"
                                            :disabled="!draft.post_url ||
                                                postingId !== null ||
                                                preparing ||
                                                !(draft.items || []).length"
                                            class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-green-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                                            <svg x-show="postingId === draft.id" x-cloak class="h-4 w-4 animate-spin"
                                                fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10"
                                                    stroke="currentColor" stroke-width="4" />
                                                <path class="opacity-75" fill="currentColor"
                                                    d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z" />
                                            </svg>

                                            <span
                                                x-text="postingId === draft.id
                                    ? 'Posting...'
                                    : 'Post This Warehouse Issue'">
                                            </span>
                                        </button>
                                    </form>

                                </div>

                            </div>
                        </template>

                    </div>

                </div>
            @endif

        </div>
    </div>

</article>
