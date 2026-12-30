@php
    $maintenance = $maintenance ?? null;
    $isEdit = $maintenance !== null;

    $selectedCraneId = old('crane_id', $maintenance?->crane_id ?? ($selectedCrane?->id ?? request('crane_id')));

    $selectedType = old('type', $maintenance?->type?->value);

    $selectedStatus = old('status', $maintenance?->status?->value ?? 'pending');

    $selectedLaborCost = old('labor_cost', $maintenance?->labor_cost ?? 0);
    $selectedOtherCost = old('other_cost', $maintenance?->other_cost ?? 0);
@endphp

<div x-data="{
    craneId: @js((string) $selectedCraneId),
    type: @js($selectedType),
    status: @js($selectedStatus),

    defects: [],
    loadingDefects: false,

    selectedDefectTypeId: @js(old('selected_defect_type_id', old('new_defects.0.defect_type_id', ''))),

    selectedDefectIds: @js(array_map('strval', old('defect_ids', []))),

    newDefects: @js(old('new_defects', [])),
    newDefectCounter: 0,

    newDefectModalOpen: false,

    newDefectDraft: {
        defect_type_id: '',
        title: '',
        description: ''
    },

    newDefectErrors: {},

    defectTypes: @js(
    ($defectTypes ?? collect())
        ->map(
            fn($type) => [
                'id' => $type->id,
                'name' => $type->name,
            ],
        )
        ->values(),
),

    async loadDefects() {
        if (!this.craneId) {
            this.defects = [];
            this.selectedDefectIds = [];
            return;
        }

        this.loadingDefects = true;

        try {
            const response = await fetch(
                `/cranes/${this.craneId}/available-defects`, {
                    headers: {
                        'Accept': 'application/json',
                    }
                }
            );

            if (!response.ok) {
                throw new Error('Failed to load crane defects.');
            }

            this.defects = await response.json();

            if (
                !this.selectedDefectTypeId &&
                this.defects.length > 0
            ) {
                this.selectedDefectTypeId = String(
                    this.defects[0].defect_type_id
                );
            }
        } catch (error) {
            console.error(error);
            this.defects = [];

            alert('Unable to load defects for this crane.');
        } finally {
            this.loadingDefects = false;
        }
    },

    async craneChanged() {
        this.selectedDefectTypeId = '';
        this.selectedDefectIds = [];
        this.newDefects = [];
        this.defects = [];

        await this.loadDefects();
    },

    addNewDefect() {
        this.newDefectDraft = {
            defect_type_id: this.selectedDefectTypeId || '',
            title: '',
            description: ''
        };

        this.newDefectErrors = {};
        this.newDefectModalOpen = true;
    },

    saveNewDefect() {
        this.newDefectErrors = {};

        const typeId = String(
            this.newDefectDraft.defect_type_id || ''
        );

        const title = this.newDefectDraft.title.trim();

        if (!typeId) {
            this.newDefectErrors.defect_type_id =
                'Please select a defect type.';
        }

        if (!title) {
            this.newDefectErrors.title =
                'Please enter a defect title.';
        }

        if (Object.keys(this.newDefectErrors).length > 0) {
            return;
        }

        this.newDefects.push({
            client_id: ++this.newDefectCounter,
            defect_type_id: typeId,
            title: title,
            description: this.newDefectDraft.description.trim()
        });

        this.selectedDefectTypeId = typeId;
        this.newDefectModalOpen = false;
    },

    filteredDefects() {
        if (!this.selectedDefectTypeId) {
            return this.defects;
        }

        return this.defects.filter(defect =>
            String(defect.defect_type_id) ===
            String(this.selectedDefectTypeId)
        );
    },

    filteredNewDefects() {
        return this.newDefects
            .map((defect, index) => ({ ...defect, index }))
            .filter(defect =>
                !this.selectedDefectTypeId ||
                String(defect.defect_type_id) ===
                String(this.selectedDefectTypeId)
            );
    },

    get selectedDefectCount() {
        return this.selectedDefectIds.length + this.newDefects.length;
    },

    removeNewDefect(index) {
        this.newDefects.splice(index, 1);
    },

    typeChanged() {
        if (this.type === 'preventive') {
            this.selectedDefectIds = [];
            this.newDefects = [];
        }
    }
}" x-init="if (craneId) loadDefects()">
    {{-- DEFAULT STATUS FOR NEW MAINTENANCE --}}
    @if (!$isEdit)
        <input type="hidden" name="status" value="pending">
    @endif

    {{-- VALIDATION ERRORS --}}
    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4">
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

    {{-- EXISTING DEFECT IDS --}}
    <template x-for="defectId in selectedDefectIds" :key="'selected-defect-' + defectId">
        <input type="hidden" name="defect_ids[]" :value="defectId">
    </template>

    {{-- NEW DEFECTS --}}
    <template x-for="(defect, index) in newDefects" :key="'new-defect-' + defect.client_id">
        <div>
            <input type="hidden" :name="`new_defects[${index}][defect_type_id]`" :value="defect.defect_type_id">

            <input type="hidden" :name="`new_defects[${index}][title]`" :value="defect.title">

            <input type="hidden" :name="`new_defects[${index}][description]`" :value="defect.description">
        </div>
    </template>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

        {{-- CRANE --}}
        <div>
            <label for="crane_id" class="block text-sm font-medium text-gray-700">
                Crane
            </label>

            <select name="crane_id" id="crane_id" x-model="craneId" @change="craneChanged()" required
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2
                       focus:border-gray-500 focus:outline-none">
                <option value="">Select crane</option>

                @foreach ($cranes as $crane)
                    <option value="{{ $crane->id }}">
                        {{ $crane->crane_code }}
                        — {{ $crane->crane_name }}
                        ({{ $crane->crane_type }})
                    </option>
                @endforeach
            </select>

            @error('crane_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- MAINTENANCE TYPE --}}
        <div>
            <label for="type" class="block text-sm font-medium text-gray-700">
                Maintenance Type
            </label>

            <select name="type" id="type" x-model="type" @change="typeChanged()" required
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2
                       focus:border-gray-500 focus:outline-none">
                <option value="">Select maintenance type</option>

                @foreach (\App\Enums\MaintenanceType::cases() as $maintenanceType)
                    <option value="{{ $maintenanceType->value }}">
                        {{ str($maintenanceType->value)->replace('_', ' ')->title() }}
                    </option>
                @endforeach
            </select>

            @error('type')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- DEFECTS --}}
        @unless ($isEdit)
            <div x-show="type === 'corrective' || type === 'inspection'" x-cloak class="col-span-full space-y-5">
                <div
                    class="flex flex-col gap-3 border-b border-gray-100 pb-4
                            sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-medium text-gray-700">
                            Crane Defects
                        </h3>

                        <p class="mt-1 text-xs text-gray-500">
                            Select existing defects or register a new defect for this crane.
                        </p>
                    </div>

                    <div
                        class="inline-flex items-center gap-1.5 rounded-full
                                bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">
                        <span x-text="selectedDefectCount"></span>
                        selected
                    </div>
                </div>

                <div x-show="!craneId" class="py-8 text-center">
                    <p class="text-sm font-medium text-gray-700">
                        Select a crane first
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Its registered defects will appear here.
                    </p>
                </div>

                <div x-show="craneId && loadingDefects" class="py-8 text-center text-sm text-gray-500">
                    Loading crane defects...
                </div>

                <div x-show="craneId && !loadingDefects" x-cloak class="space-y-5">
                    <div
                        class="flex flex-col gap-3 sm:flex-row sm:items-end
                                sm:justify-between">
                        <div class="w-full sm:w-1/2">
                            <label for="selected_defect_type_id" class="mb-1.5 block text-sm font-medium text-gray-700">
                                Filter by Defect Type
                            </label>

                            <select id="selected_defect_type_id" x-model="selectedDefectTypeId"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2
                                       text-sm focus:border-gray-500 focus:outline-none">
                                <option value="">All defect types</option>

                                @foreach ($defectTypes as $defectType)
                                    <option value="{{ $defectType->id }}">
                                        {{ $defectType->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <button type="button" @click="addNewDefect()" :disabled="!craneId"
                            class="inline-flex items-center justify-center gap-2 rounded-lg
                                   bg-gray-900 px-4 py-2 text-sm font-medium text-white
                                   transition-colors hover:bg-gray-800
                                   disabled:cursor-not-allowed disabled:opacity-50">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5" />
                            </svg>

                            Register Defect
                        </button>
                    </div>

                    <div>
                        <div class="mb-3 flex items-center justify-between">
                            <h4 class="text-sm font-medium text-gray-700">
                                Available Defects
                            </h4>

                            <span class="text-xs text-gray-500"
                                x-text="filteredDefects().length +
                                    filteredNewDefects().length + ' defects'"></span>
                        </div>

                        <div class="max-h-[260px] overflow-y-auto overscroll-contain pr-2">
                            <div
                                class="grid grid-cols-1 gap-x-6 gap-y-5
                                        sm:grid-cols-2 lg:grid-cols-3">

                                {{-- EXISTING DEFECTS --}}
                                <template x-for="defect in filteredDefects()" :key="'existing-' + defect.id">
                                    <label class="flex cursor-pointer items-start gap-3">
                                        <input type="checkbox" :value="String(defect.id)" x-model="selectedDefectIds"
                                            class="mt-0.5 h-4 w-4 shrink-0 rounded
                                                   border-gray-300 text-blue-600
                                                   focus:ring-blue-500">

                                        <div class="min-w-0 flex-1">
                                            <p class="break-words text-sm font-medium
                                                       leading-5 text-gray-900"
                                                x-text="defect.title"></p>

                                            <div
                                                class="mt-1.5 flex flex-wrap items-center
                                                        gap-x-2 gap-y-1 text-xs">
                                                <span class="text-gray-500"
                                                    x-text="(defect.occurrences_count ?? 0) +
                                                        ' occurrences'"></span>

                                                <span class="text-gray-300">·</span>

                                                <span class="font-medium text-amber-700" x-show="defect.status === 'open'">
                                                    Open
                                                </span>

                                                <span class="font-medium text-blue-700"
                                                    x-show="defect.status === 'in_progress'">
                                                    In Progress
                                                </span>

                                                <span class="font-medium text-green-700"
                                                    x-show="defect.status === 'resolved'">
                                                    Resolved
                                                </span>
                                            </div>

                                            <p x-show="defect.description"
                                                class="mt-1 line-clamp-2 text-xs leading-5
                                                       text-gray-500"
                                                x-text="defect.description"></p>

                                            <div x-show="defect.has_unresolved_occurrence"
                                                class="mt-2 inline-flex items-center rounded-full
                                                       bg-amber-50 px-2 py-1 text-xs
                                                       font-medium text-amber-700">
                                                Already reported
                                            </div>
                                        </div>
                                    </label>
                                </template>

                                {{-- NEW DEFECTS --}}
                                <template x-for="defect in filteredNewDefects()" :key="'new-' + defect.client_id">
                                    <div class="flex items-start gap-3">
                                        <input type="checkbox" checked disabled
                                            class="mt-0.5 h-4 w-4 shrink-0 rounded
                                                   border-blue-300 bg-blue-100 text-blue-600">

                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="break-words text-sm font-medium
                                                           leading-5 text-gray-900"
                                                    x-text="defect.title"></p>

                                                <span
                                                    class="rounded-full bg-blue-100 px-2 py-0.5
                                                             text-xs font-medium text-blue-700">
                                                    New
                                                </span>
                                            </div>

                                            <p class="mt-1.5 text-xs text-blue-700">
                                                Will be registered
                                            </p>

                                            <button type="button" @click="removeNewDefect(defect.index)"
                                                class="mt-1.5 text-xs font-medium text-red-600
                                                       hover:text-red-700">
                                                Remove
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div x-show="filteredDefects().length === 0 &&
                                filteredNewDefects().length === 0"
                            class="py-8 text-center">
                            <p class="text-sm font-medium text-gray-700">
                                No defects found
                            </p>

                            <p class="mt-1 text-xs text-gray-500">
                                Use Register Defect to add a new defect.
                            </p>
                        </div>
                    </div>
                </div>

                @error('defect_ids')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror

                @error('defect_ids.*')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- REGISTER NEW DEFECT MODAL --}}
            <div x-show="newDefectModalOpen" x-cloak x-transition.opacity
                @keydown.escape.window="newDefectModalOpen = false"
                class="fixed inset-0 z-50 flex items-center justify-center
                       overflow-y-auto bg-gray-900/40 p-4">
                <div @click.outside="newDefectModalOpen = false"
                    class="my-auto w-full max-w-lg overflow-hidden rounded-xl
                           bg-white shadow-xl">
                    <div
                        class="flex items-start justify-between border-b
                                border-gray-100 px-5 py-4 sm:px-6">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">
                                Register New Defect
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                Add a new defect to the selected crane.
                            </p>
                        </div>

                        <button type="button" @click="newDefectModalOpen = false" aria-label="Close modal"
                            class="rounded-lg p-1 text-gray-400 transition
                                   hover:bg-gray-100 hover:text-gray-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-4 px-5 py-5 sm:px-6">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Defect Type
                            </label>

                            <select x-model="newDefectDraft.defect_type_id"
                                class="block w-full rounded-lg border border-gray-300
                                       px-3 py-2 text-sm focus:border-gray-500
                                       focus:outline-none">
                                <option value="">Select defect type</option>

                                <template x-for="defectType in defectTypes" :key="defectType.id">
                                    <option :value="String(defectType.id)" x-text="defectType.name"></option>
                                </template>
                            </select>

                            <p x-show="newDefectErrors.defect_type_id" x-text="newDefectErrors.defect_type_id"
                                class="mt-1 text-xs text-red-600"></p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Defect Title
                            </label>

                            <input type="text" x-model="newDefectDraft.title" maxlength="255"
                                placeholder="e.g. Hoisting motor abnormal noise"
                                class="block w-full rounded-lg border border-gray-300
                                       px-3 py-2 text-sm focus:border-gray-500
                                       focus:outline-none">

                            <p x-show="newDefectErrors.title" x-text="newDefectErrors.title"
                                class="mt-1 text-xs text-red-600"></p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Description
                                <span class="font-normal text-gray-400">(Optional)</span>
                            </label>

                            <textarea x-model="newDefectDraft.description" rows="3" placeholder="Describe the problem..."
                                class="block w-full rounded-lg border border-gray-300
                                       px-3 py-2 text-sm focus:border-gray-500
                                       focus:outline-none"></textarea>
                        </div>
                    </div>

                    <div
                        class="flex justify-end gap-3 border-t border-gray-100
                                bg-gray-50 px-5 py-4 sm:px-6">
                        <button type="button" @click="newDefectModalOpen = false"
                            class="rounded-lg border border-gray-300 bg-white
                                   px-4 py-2 text-sm font-medium text-gray-700
                                   transition hover:bg-gray-100">
                            Cancel
                        </button>

                        <button type="button" @click="saveNewDefect()"
                            class="rounded-lg bg-gray-900 px-4 py-2 text-sm
                                   font-medium text-white transition hover:bg-gray-800">
                            Add Defect
                        </button>
                    </div>
                </div>
            </div>
        @endunless

        {{-- MAINTENANCE TITLE --}}
        <div>
            <label for="title" class="block text-sm font-medium text-gray-700">
                Maintenance Title
            </label>

            <input type="text" name="title" id="title"
                value="{{ old('title', $maintenance?->title ?? '') }}" placeholder="e.g. Hoisting Motor Repair"
                required
                class="mt-1 block w-full rounded-lg border border-gray-300
                       px-3 py-2 focus:border-gray-500 focus:outline-none">

            @error('title')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- STATUS: EDIT ONLY --}}
        @if ($isEdit)
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700">
                    Status
                </label>

                <select name="status" id="status" x-model="status" required
                    class="mt-1 block w-full rounded-lg border border-gray-300
                           px-3 py-2 focus:border-gray-500 focus:outline-none">
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}">
                            {{ str($statusOption->value)->replace('_', ' ')->title() }}
                        </option>
                    @endforeach
                </select>

                @error('status')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @endif

        {{-- REPORTED AT --}}
        <div>
            <label for="reported_at" class="block text-sm font-medium text-gray-700">
                Reported At
            </label>

            <input type="datetime-local" name="reported_at" id="reported_at"
                value="{{ old(
                    'reported_at',
                    $maintenance?->reported_at ? $maintenance->reported_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i'),
                ) }}"
                required
                class="mt-1 block w-full rounded-lg border border-gray-300
                       px-3 py-2 focus:border-gray-500 focus:outline-none">

            @error('reported_at')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- SERVICE PROVIDER --}}
        <div>
            <label for="service_provider" class="block text-sm font-medium text-gray-700">
                Service Provider
            </label>

            <input type="text" name="service_provider" id="service_provider"
                value="{{ old('service_provider', $maintenance?->service_provider ?? '') }}"
                placeholder="Workshop / Company"
                class="mt-1 block w-full rounded-lg border border-gray-300
                       px-3 py-2 focus:border-gray-500 focus:outline-none">

            @error('service_provider')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- STARTED AT --}}
        <div x-show="status === 'in_progress' || status === 'completed'" x-cloak>
            <label for="started_at" class="block text-sm font-medium text-gray-700">
                Started At
            </label>

            <input type="datetime-local" name="started_at" id="started_at"
                value="{{ old('started_at', $maintenance?->started_at ? $maintenance->started_at->format('Y-m-d\TH:i') : '') }}"
                class="mt-1 block w-full rounded-lg border border-gray-300
                       px-3 py-2 focus:border-gray-500 focus:outline-none">

            @error('started_at')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- COMPLETED AT --}}
        <div x-show="status === 'completed'" x-cloak>
            <label for="completed_at" class="block text-sm font-medium text-gray-700">
                Completed At
            </label>

            <input type="datetime-local" name="completed_at" id="completed_at"
                value="{{ old('completed_at', $maintenance?->completed_at ? $maintenance->completed_at->format('Y-m-d\TH:i') : '') }}"
                class="mt-1 block w-full rounded-lg border border-gray-300
                       px-3 py-2 focus:border-gray-500 focus:outline-none">

            @error('completed_at')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- COST: EDIT ONLY --}}
    @if ($isEdit)
        <div class="mt-6 rounded-xl border border-gray-200 bg-gray-50 p-5">
            <h3 class="text-base font-semibold text-gray-900">
                Cost
            </h3>

            <p class="mt-1 text-sm text-gray-500">
                Labor and other costs are entered here. Parts are added separately
                from the crane maintenance details page.
            </p>

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="labor_cost" class="block text-sm font-medium text-gray-700">
                        Labor Cost
                    </label>

                    <input type="number" name="labor_cost" id="labor_cost" value="{{ $selectedLaborCost }}"
                        min="0" step="0.01" placeholder="0.00"
                        class="mt-1 block w-full rounded-lg border border-gray-300
                               px-3 py-2 focus:border-gray-500 focus:outline-none">

                    @error('labor_cost')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="other_cost" class="block text-sm font-medium text-gray-700">
                        Other Cost
                    </label>

                    <input type="number" name="other_cost" id="other_cost" value="{{ $selectedOtherCost }}"
                        min="0" step="0.01" placeholder="0.00"
                        class="mt-1 block w-full rounded-lg border border-gray-300
                               px-3 py-2 focus:border-gray-500 focus:outline-none">

                    @error('other_cost')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>
    @endif

    {{-- DESCRIPTION --}}
    <div class="mt-5">
        <label for="description" class="block text-sm font-medium text-gray-700">
            Description
        </label>

        <textarea name="description" id="description" rows="4" placeholder="Describe the crane maintenance work..."
            class="mt-1 block w-full rounded-lg border border-gray-300
                   px-3 py-2 focus:border-gray-500 focus:outline-none">{{ old('description', $maintenance?->description ?? '') }}</textarea>

        @error('description')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- NOTES --}}
    <div class="mt-5">
        <label for="notes" class="block text-sm font-medium text-gray-700">
            Notes
        </label>

        <textarea name="notes" id="notes" rows="4" placeholder="Additional notes..."
            class="mt-1 block w-full rounded-lg border border-gray-300
                   px-3 py-2 focus:border-gray-500 focus:outline-none">{{ old('notes', $maintenance?->notes ?? '') }}</textarea>

        @error('notes')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>
