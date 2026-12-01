@php
    $maintenance = $maintenance ?? null;

    $isEdit = $maintenance !== null;

    $selectedVehicleId = old(
        'vehicle_id',
        $maintenance?->vehicle_id ?? request('vehicle_id')
    );

    $selectedType = old(
        'type',
        $maintenance?->type?->value
    );


    $selectedStatus = old(
        'status',
        $maintenance?->status?->value ?? 'pending'
    );

    $selectedScheduleId = old(
        'maintenance_schedule_id',
        $maintenance?->maintenance_schedule_id
    );

    $selectedServiceKilometers = old(
        'service_kilometers',
        $maintenance?->service_kilometers
    );

    $selectedLaborCost = old(
        'labor_cost',
        $maintenance?->labor_cost ?? 0
    );

    $selectedOtherCost = old(
        'other_cost',
        $maintenance?->other_cost ?? 0
    );
@endphp


<div x-data="{
        vehicleId: @js($selectedVehicleId),

        type: @js($selectedType),

        status: @js($selectedStatus),

        defects: [],
        selectedDefectTypeId: @js(
            old('selected_defect_type_id', old('new_defects.0.defect_type_id', ''))
        ),

        selectedDefectIds: @js(
            array_map('strval', old('defect_ids', []))
        ),
        loadingDefects: false,

        newDefects: @js(old('new_defects', [])),

        newDefectModalOpen: false,

        newDefectCounter: 0,

        newDefectDraft: {
            defect_type_id: '',
            title: '',
            description: ''
        },

        newDefectErrors: {},

        defectTypes: @js(
            ($defectTypes ?? collect())->map(fn($type) => [
                'id' => $type->id,
                'name' => $type->name,
            ])->values()
        ),

        async loadDefects() {
            if (!this.vehicleId) {
                this.defects = [];
                this.selectedDefectIds = [];
                return;
            }

            this.loadingDefects = true;

            try {
                const response = await fetch(
                    `/vehicles/${this.vehicleId}/available-defects`,
                    {
                        headers: {
                            'Accept': 'application/json',
                        }
                    }
                );

                if (!response.ok) {
                    throw new Error('Failed to load vehicle defects.');
                }

                this.defects = await response.json();

                // Select the first defect type automatically when available.
                if (
                    !this.selectedDefectTypeId &&
                    this.defects.length > 0
                ) {
                    this.selectedDefectTypeId = String(this.defects[0].defect_type_id);
                }

            } catch (error) {
                console.error(error);
                this.defects = [];

                alert('Unable to load defects for this vehicle.');

            } finally {
                this.loadingDefects = false;
            }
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

            const typeId = String(this.newDefectDraft.defect_type_id || '');
            const title = this.newDefectDraft.title.trim();

            if (!typeId) {
                this.newDefectErrors.defect_type_id = 'Please select a defect type.';
            }

            if (!title) {
                this.newDefectErrors.title = 'Please enter a defect title.';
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
            this.newDefectErrors = {};
        },

        filteredDefects() {
            if (!this.selectedDefectTypeId) {
                return [];
            }

            return this.defects.filter(defect =>
                String(defect.defect_type_id) === String(this.selectedDefectTypeId)
            );
        },

        filteredNewDefects() {
            if (!this.selectedDefectTypeId) {
                return [];
            }

            return this.newDefects
                .map((defect, index) => ({ ...defect, index }))
                .filter(defect =>
                    String(defect.defect_type_id) === String(this.selectedDefectTypeId)
                );
        },

        get selectedDefectCount() {
            return this.selectedDefectIds.length + this.newDefects.length;
        },

        removeNewDefect(index) {
            this.newDefects.splice(index, 1);
        },

        selectedScheduleId: @js($selectedScheduleId),

        schedules: @js($schedules ?? []),

        loadingSchedules: false,

        async loadSchedules() {

            /*
            |--------------------------------------------------------------------------
            | No vehicle selected
            |--------------------------------------------------------------------------
            */

            if (!this.vehicleId) {
                this.schedules = [];
                this.selectedScheduleId = '';
                return;
            }


            this.loadingSchedules = true;


            try {

                const response = await fetch(
                    `/vehicles/${this.vehicleId}/maintenance-schedules`,
                    {
                        headers: {
                            'Accept': 'application/json',
                        }
                    }
                );


                if (!response.ok) {
                    throw new Error(
                        'Failed to load maintenance schedules.'
                    );
                }


                this.schedules = await response.json();


                /*
                |--------------------------------------------------------------------------
                | Make sure currently selected schedule still belongs
                | to the selected vehicle.
                |--------------------------------------------------------------------------
                */

                const scheduleExists = this.schedules.some(
                    schedule =>
                        String(schedule.id)
                        === String(this.selectedScheduleId)
                );


                if (!scheduleExists) {
                    this.selectedScheduleId = '';
                }

            } catch (error) {

                console.error(error);

                this.schedules = [];

                this.selectedScheduleId = '';

            } finally {

                this.loadingSchedules = false;

            }
        },


        /*
        |--------------------------------------------------------------------------
        | Vehicle changed
        |--------------------------------------------------------------------------
        */

        async vehicleChanged() {
            this.selectedDefectTypeId = '';
            this.selectedScheduleId = '';

            // Defects from the previous vehicle must not remain selected.
            this.defects = [];
            this.selectedDefectIds = [];
            this.newDefects = [];

            await Promise.all([
                this.loadSchedules(),
                this.loadDefects(),
            ]);
        },


        /*
        |--------------------------------------------------------------------------
        | Type changed
        |--------------------------------------------------------------------------
        */

        typeChanged() {

            if (this.type !== 'preventive') {
                this.selectedScheduleId = '';
            }

            if (this.type === 'preventive') {
                this.selectedDefectIds = [];
                this.newDefects = [];
            }
        }

    }" x-init="
        if (vehicleId) {
            loadSchedules();
            loadDefects();
        }
    ">

    {{-- MAIN FORM GRID --}}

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

    {{-- Submit every selected existing defect, including defects
    from categories that are not currently displayed. --}}
    <template x-for="defectId in selectedDefectIds" :key="'selected-defect-' + defectId">
        <input type="hidden" name="defect_ids[]" :value="defectId">
    </template>

    {{-- Submit newly registered defects --}}
    <template x-for="(defect, index) in newDefects" :key="'new-defect-input-' + defect.client_id">

        <div>
            <input type="hidden" :name="`new_defects[${index}][defect_type_id]`" :value="defect.defect_type_id">

            <input type="hidden" :name="`new_defects[${index}][title]`" :value="defect.title">

            <input type="hidden" :name="`new_defects[${index}][description]`" :value="defect.description">
        </div>

    </template>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

        {{-- VEHICLE --}}
        <div>
            <label for="vehicle_id" class="block text-sm font-medium text-gray-700">
                Vehicle
            </label>

            <select name="vehicle_id" id="vehicle_id" x-model="vehicleId" @change="vehicleChanged()"
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none"
                required>
                <option value="">Select vehicle</option>

                @foreach($vehicles as $vehicle)
                    <option value="{{ $vehicle->id }}">
                        {{ $vehicle->vehicle_code }} — {{ $vehicle->name }}
                    </option>
                @endforeach
            </select>

            @error('vehicle_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- MAINTENANCE TYPE --}}
        <div>
            <label for="type" class="block text-sm font-medium text-gray-700">
                Maintenance Type
            </label>

            <select name="type" id="type" x-model="type" @change="typeChanged()"
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none"
                required>
                <option value="">Select maintenance type</option>

                @foreach(\App\Enums\MaintenanceType::cases() as $maintenanceType)
                    <option value="{{ $maintenanceType->value }}">
                        {{ str($maintenanceType->value)->replace('_', ' ')->title() }}
                    </option>
                @endforeach
            </select>

            @error('type')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>


        @unless($isEdit)
            <div x-show="type === 'corrective' || type === 'inspection'" x-cloak class="col-span-full space-y-5">
                <div class="col-span-full space-y-5">
                    {{-- VEHICLE DEFECTS --}}
                    <div class="space-y-5">

                        {{-- Section heading --}}
                        <div
                            class="flex flex-col gap-3 border-b border-gray-100 pb-4 sm:flex-row sm:items-center sm:justify-between">

                            <div>
                                <h3 class="text-sm font-medium text-gray-700">
                                    Vehicle Defects
                                </h3>

                                <p class="mt-1 text-xs text-gray-500">
                                    Select existing defects or register a new one for this maintenance.
                                </p>
                            </div>

                            <div
                                class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">
                                <span x-text="selectedDefectCount"></span>
                                selected
                            </div>
                        </div>

                        {{-- No vehicle --}}
                        <div x-show="!vehicleId" class="py-8 text-center">

                            <p class="text-sm font-medium text-gray-700">
                                Select a vehicle first
                            </p>

                            <p class="mt-1 text-xs text-gray-500">
                                Its registered defects will appear here.
                            </p>
                        </div>

                        {{-- Loading --}}
                        <div x-show="vehicleId && loadingDefects"
                            class="flex items-center justify-center gap-3 py-8 text-sm text-gray-500">

                            <svg class="h-5 w-5 animate-spin text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none"
                                viewBox="0 0 24 24">

                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />

                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                            </svg>

                            Loading vehicle defects...
                        </div>

                        {{-- Defect selection --}}
                        <div x-show="vehicleId && !loadingDefects" x-cloak class="space-y-5">

                            {{-- Filter and Register Button --}}
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">

                                {{-- Defect Type Filter --}}
                                <div class="w-full md:w-[calc(50%-0.625rem)]">
                                    <label for="selected_defect_type_id"
                                        class="mb-1.5 block text-sm font-medium text-gray-700">
                                        Filter by Defect Type
                                    </label>

                                    <select id="selected_defect_type_id" x-model="selectedDefectTypeId" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700
                               focus:border-gray-500 focus:outline-none">
                                        <option value="">All defect types</option>

                                        @foreach ($defectTypes as $defectType)
                                            <option value="{{ $defectType->id }}">
                                                {{ $defectType->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Register Defect --}}
                                <button type="button" @click="addNewDefect()" :disabled="!vehicleId" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg
                           bg-gray-900 px-4 py-2 text-sm font-medium text-white
                           transition-colors hover:bg-gray-800
                           disabled:cursor-not-allowed disabled:opacity-50">

                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 5v14m7-7H5" />
                                    </svg>

                                    Register Defect
                                </button>
                            </div>

                            {{-- Available Defects --}}
                            <div x-show="selectedDefectTypeId">

                                <div class="mb-3 flex items-center justify-between">
                                    <h4 class="text-sm font-medium text-gray-700">
                                        Available Defects
                                    </h4>

                                    <span class="text-xs text-gray-500"
                                        x-text="filteredDefects().length + filteredNewDefects().length + ' defects'">
                                    </span>
                                </div>

                                {{-- Defect Cards --}}

                                {{-- Scrollable Defects List --}}
                                <div class="max-h-[260px] overflow-y-auto overscroll-contain pr-2">

                                    <div class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">

                                        {{-- Existing Defects --}}
                                        <template x-for="defect in filteredDefects()" :key="'existing-' + defect.id">

                                            <label class="flex cursor-pointer items-start gap-3">

                                                <input type="checkbox" :value="String(defect.id)"
                                                    x-model="selectedDefectIds" class="mt-0.5 h-4 w-4 shrink-0 rounded border-gray-300
                               text-blue-600 focus:ring-blue-500">

                                                <div class="min-w-0 flex-1">

                                                    <p class="break-words text-sm font-medium leading-5 text-gray-900"
                                                        x-text="defect.title">
                                                    </p>

                                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">

                                                        <span class="text-gray-500"
                                                            x-text="defect.occurrences_count + ' occurrences'">
                                                        </span>

                                                        <span class="text-gray-300">·</span>

                                                        <span x-show="defect.status === 'open'"
                                                            class="font-medium text-amber-700">
                                                            Open
                                                        </span>

                                                        <span x-show="defect.status === 'in_progress'"
                                                            class="font-medium text-blue-700">
                                                            In Progress
                                                        </span>

                                                        <span x-show="defect.status === 'resolved'"
                                                            class="font-medium text-green-700">
                                                            Resolved
                                                        </span>

                                                        <span
                                                            x-show="!['open', 'in_progress', 'resolved'].includes(defect.status)"
                                                            class="font-medium text-gray-500" x-text="defect.status">
                                                        </span>

                                                    </div>

                                                    <p x-show="defect.description"
                                                        class="mt-1 line-clamp-2 text-xs leading-5 text-gray-500"
                                                        x-text="defect.description">
                                                    </p>

                                                    {{-- Compact unresolved warning --}}
                                                    <div x-show="defect.has_unresolved_occurrence" class="mt-2 inline-flex items-center gap-1 rounded-full
                                   bg-amber-50 px-2 py-1 text-xs font-medium text-amber-700">

                                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M12 9v3m0 4h.01M10.3 3.9 2.7 17.1A2 2 0 0 0 4.4 20h15.2a2 2 0 0 0 1.7-2.9L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                                                        </svg>

                                                        Already reported
                                                    </div>

                                                </div>
                                            </label>

                                        </template>

                                        {{-- Newly Registered Defects --}}
                                        <template x-for="defect in filteredNewDefects()" :key="'new-' + defect.client_id">

                                            <div class="flex items-start gap-3">

                                                <input type="checkbox" checked disabled class="mt-0.5 h-4 w-4 shrink-0 rounded border-blue-300
                               bg-blue-100 text-blue-600">

                                                <div class="min-w-0 flex-1">

                                                    <div class="flex flex-wrap items-center gap-2">

                                                        <p class="break-words text-sm font-medium leading-5 text-gray-900"
                                                            x-text="defect.title">
                                                        </p>

                                                        <span class="rounded-full bg-blue-100 px-2 py-0.5
                                         text-xs font-medium text-blue-700">
                                                            New
                                                        </span>

                                                    </div>

                                                    <p class="mt-1.5 text-xs text-blue-700">
                                                        Will be registered
                                                    </p>

                                                    <button type="button" @click="removeNewDefect(defect.index)"
                                                        class="mt-1.5 text-xs font-medium text-red-600 hover:text-red-700">
                                                        Remove
                                                    </button>

                                                </div>
                                            </div>

                                        </template>

                                    </div>
                                </div>
                                {{-- Empty State --}}
                                <div x-show="filteredDefects().length === 0 && filteredNewDefects().length === 0"
                                    class="py-8 text-center">

                                    <p class="text-sm font-medium text-gray-700">
                                        No defects in this category
                                    </p>

                                    <p class="mt-1 text-xs text-gray-500">
                                        Use Register Defect to add a new defect.
                                    </p>
                                </div>

                            </div>

                            {{-- No Category Selected --}}
                            <div x-show="!selectedDefectTypeId" class="py-6 text-center text-sm text-gray-500">
                                Choose a defect type to see its registered defects.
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
                        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/40 p-4">

                        <div @click.outside="newDefectModalOpen = false" x-transition
                            class="my-auto w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-xl">

                            {{-- Modal header --}}
                            <div class="flex items-start justify-between border-b border-gray-100 px-5 py-4 sm:px-6">

                                <div>
                                    <h3 class="text-base font-semibold text-gray-900">
                                        Register New Defect
                                    </h3>

                                    <p class="mt-1 text-sm text-gray-500">
                                        Add a new defect to the selected vehicle.
                                    </p>
                                </div>

                                <button type="button" @click="newDefectModalOpen = false" aria-label="Close modal"
                                    class="rounded-lg p-1 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700">

                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>

                            </div>

                            {{-- Modal body --}}
                            <div class="space-y-4 px-5 py-5 sm:px-6">

                                {{-- Defect type --}}
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                        Defect Type
                                    </label>

                                    <select x-model="newDefectDraft.defect_type_id"
                                        class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500">

                                        <option value="">Select defect type</option>

                                        <template x-for="defectType in defectTypes" :key="defectType.id">
                                            <option :value="String(defectType.id)" x-text="defectType.name"></option>
                                        </template>

                                    </select>

                                    <p x-show="newDefectErrors.defect_type_id" x-text="newDefectErrors.defect_type_id"
                                        class="mt-1 text-xs text-red-600">
                                    </p>
                                </div>

                                {{-- Title --}}
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                        Defect Title
                                    </label>

                                    <input type="text" x-model="newDefectDraft.title" maxlength="255"
                                        placeholder="e.g. Engine overheating"
                                        class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500">

                                    <p x-show="newDefectErrors.title" x-text="newDefectErrors.title"
                                        class="mt-1 text-xs text-red-600">
                                    </p>
                                </div>

                                {{-- Description --}}
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                        Description
                                        <span class="font-normal text-gray-400">(Optional)</span>
                                    </label>

                                    <textarea x-model="newDefectDraft.description" rows="3"
                                        placeholder="Describe the problem..."
                                        class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500"></textarea>
                                </div>

                            </div>

                            {{-- Modal footer --}}
                            <div class="flex justify-end gap-3 border-t border-gray-100 bg-gray-50 px-5 py-4 sm:px-6">

                                <button type="button" @click="newDefectModalOpen = false"
                                    class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100">
                                    Cancel
                                </button>

                                <button type="button" @click="saveNewDefect()"
                                    class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-gray-800">
                                    Add Defect
                                </button>

                            </div>

                        </div>
                    </div>
                </div>
            </div>
        @endunless


        {{-- TITLE --}}
        <div>
            <label for="title" class="block text-sm font-medium text-gray-700">
                Maintenance Title
            </label>

            <input type="text" name="title" id="title" value="{{ old('title', $maintenance?->title ?? '') }}"
                placeholder="e.g. Engine Repair"
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none"
                required>

            @error('title')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- PREVENTIVE MAINTENANCE SCHEDULE --}}
        <div x-show="type === 'preventive'" x-cloak>

            {{-- No vehicle selected --}}
            <div x-show="!vehicleId" x-cloak class="mt-7 rounded-lg bg-yellow-50 px-3 py-2 text-sm text-yellow-700">
                Please select a vehicle first to view its maintenance schedules.
            </div>

            {{-- Vehicle selected --}}
            <div x-show="vehicleId" x-cloak>
                <label for="maintenance_schedule_id" class="block text-sm font-medium text-gray-700">
                    Maintenance Schedule
                </label>

                <select name="maintenance_schedule_id" id="maintenance_schedule_id" x-model="selectedScheduleId"
                    :required="type === 'preventive' && !!vehicleId"
                    class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none">
                    <option value="">Select preventive maintenance schedule</option>

                    <template x-for="schedule in schedules" :key="schedule.id">
                        <option :value="schedule.id" x-text="schedule.title"></option>
                    </template>
                </select>

                @error('maintenance_schedule_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror

                {{-- Loading --}}
                <div x-show="loadingSchedules" x-cloak class="mt-2 text-sm text-gray-500">
                    Loading maintenance schedules...
                </div>

                {{-- No schedules --}}
                <div x-show="!loadingSchedules && vehicleId && schedules.length === 0" x-cloak
                    class="mt-2 flex flex-wrap items-center justify-between gap-2 rounded-lg border-amber-200 bg-amber-50 px-3 py-2 text-sm">
                    <p class="text-amber-800">
                        No active maintenance schedules for this vehicle.
                    </p>

                    <a :href="'{{ route('maintenance-schedules.create') }}?vehicle_id=' + encodeURIComponent(vehicleId)"
                        class="inline-flex shrink-0 items-center gap-1 font-medium text-indigo-700 transition-colors hover:text-indigo-900 hover:underline">
                        Create Schedule
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- SERVICE KILOMETERS --}}
        <div>
            <label for="service_kilometers" class="block text-sm font-medium text-gray-700">
                Service Kilometers
            </label>

            <input type="number" name="service_kilometers" id="service_kilometers"
                value="{{ $selectedServiceKilometers }}" min="0" step="1" placeholder="e.g. 55200"
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none">

            @error('service_kilometers')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <p class="mt-1 text-xs text-gray-500">
                Odometer reading when this maintenance was performed.
            </p>
        </div>

        {{-- STATUS --}}
        @if($isEdit)
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700">
                    Status
                </label>

                <select name="status" id="status" x-model="status"
                    class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none"
                    required>
                    @foreach($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}">
                            {{ str($statusOption->value)->replace('_', ' ')->title() }}
                        </option>
                    @endforeach
                </select>

                @error('status')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @else
            {{-- New records always start as Pending. --}}
        @endif

        {{-- REPORTED AT --}}
        <div>
            <label for="reported_at" class="block text-sm font-medium text-gray-700">
                Reported At
            </label>

            <input type="datetime-local" name="reported_at" id="reported_at" value="{{ old(
    'reported_at',
    $maintenance?->reported_at
    ? $maintenance->reported_at->format('Y-m-d\TH:i')
    : now()->format('Y-m-d\TH:i')
) }}" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none"
                required>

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
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none">

            @error('service_provider')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- STARTED AT --}}
        <template x-if="status === 'in_progress' || status === 'completed'">
            <div>
                <label for="started_at" class="block text-sm font-medium text-gray-700">
                    Started At
                </label>

                <input type="datetime-local" name="started_at" id="started_at" value="{{ old(
    'started_at',
    $maintenance?->started_at
    ? $maintenance->started_at->format('Y-m-d\TH:i')
    : ''
) }}" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none">

                @error('started_at')
                    <p class="mt-1 text-sm text-red-600">
                        {{ $message }}
                    </p>
                @enderror
            </div>
        </template>

        {{-- COMPLETED AT --}}
        <template x-if="status === 'completed'">
            <div>
                <label for="completed_at" class="block text-sm font-medium text-gray-700">
                    Completed At
                </label>

                <input type="datetime-local" name="completed_at" id="completed_at" value="{{ old(
    'completed_at',
    $maintenance?->completed_at
    ? $maintenance->completed_at->format('Y-m-d\TH:i')
    : ''
) }}" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none">

                @error('completed_at')
                    <p class="mt-1 text-sm text-red-600">
                        {{ $message }}
                    </p>
                @enderror
            </div>
        </template>

    </div>

    {{-- COST --}}

    @if($isEdit)
        <div class="mt-6 rounded-xl border border-gray-200 bg-gray-50 p-5">

            <h3 class="text-base font-semibold text-gray-900">
                Cost
            </h3>

            <p class="mt-1 text-sm text-gray-500">
                Labor and other costs are entered here. Parts are added
                separately from the maintenance details page.
            </p>


            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">


                {{-- LABOR COST --}}

                <div>

                    <label for="labor_cost" class="block text-sm font-medium text-gray-700">
                        Labor Cost
                    </label>

                    <input type="number" name="labor_cost" id="labor_cost" value="{{ $selectedLaborCost }}" min="0"
                        step="0.01"
                        class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none"
                        placeholder="0.00">


                    @error('labor_cost')

                        <p class="mt-1 text-sm text-red-600">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- OTHER COST --}}

                <div>

                    <label for="other_cost" class="block text-sm font-medium text-gray-700">
                        Other Cost
                    </label>

                    <input type="number" name="other_cost" id="other_cost" value="{{ $selectedOtherCost }}" min="0"
                        step="0.01"
                        class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none"
                        placeholder="0.00">


                    @error('other_cost')

                        <p class="mt-1 text-sm text-red-600">
                            {{ $message }}
                        </p>

                    @enderror

                </div>

            </div>


            {{-- PARTS INFORMATION --}}

            <!-- <div class="mt-4 rounded-lg border border-blue-100 bg-blue-50 p-4">

                                                                                                                        <p class="text-sm font-medium text-blue-900">
                                                                                                                            Parts Cost
                                                                                                                        </p>

                                                                                                                        <p class="mt-1 text-sm text-blue-700">
                                                                                                                            Parts are not entered manually here. Add the actual parts
                                                                                                                            used after saving the maintenance record.
                                                                                                                        </p>

                                                                                                                    </div> -->

        </div>
    @endif

    {{-- DESCRIPTION --}}

    <div class="mt-5">

        <label for="description" class="block text-sm font-medium text-gray-700">
            Description
        </label>

        <textarea name="description" id="description" rows="4" placeholder="Describe the maintenance work..."
            class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none">{{ old(
    'description',
    $maintenance?->description ?? ''
) }}
        </textarea>


        @error('description')

            <p class="mt-1 text-sm text-red-600">
                {{ $message }}
            </p>

        @enderror

    </div>


    {{-- NOTES --}}

    <div class="mt-5">

        <label for="notes" class="block text-sm font-medium text-gray-700">
            Notes
        </label>

        <textarea name="notes" id="notes" rows="4" placeholder="Additional notes..."
            class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-gray-500 focus:outline-none">{{ old(
    'notes',
    $maintenance?->notes ?? ''
) }}
        </textarea>


        @error('notes')

            <p class="mt-1 text-sm text-red-600">
                {{ $message }}
            </p>

        @enderror

    </div>

</div>