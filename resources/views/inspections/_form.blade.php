@php
    $isEdit = $inspection !== null;

    $initialFindings = old('findings');

    if ($initialFindings === null) {
        $initialFindings = $isEdit
            ? $inspection->findings
                ->map(
                    fn($finding) => [
                        'id' => $finding->id,
                        'defect_source' => $finding->defect_source,
                        'asset_defect_id' => $finding->asset_defect_id,
                        'recurrence_of_defect_id' => $finding->recurrence_of_defect_id,
                        'defect_type_id' => $finding->defect_type_id,
                        'title' => $finding->title,
                        'description' => $finding->description,
                        'before_description' => $finding->before_description,
                        'severity' => $finding->severity?->value,
                        'inspector_note' => $finding->inspector_note,
                        'recommendation' => $finding->recommendation,
                        'requires_maintenance' => $finding->requires_maintenance,
                        'attachments' => $finding->attachments
                            ->map(
                                fn($attachment) => [
                                    'id' => $attachment->id,
                                    'name' => $attachment->file_name,
                                    'url' => asset('storage/' . $attachment->file_path),
                                ],
                            )
                            ->values(),
                    ],
                )
                ->values()
                ->all()
            : [];
    }

    $initialFindings = collect($initialFindings)
        ->map(fn($finding) => collect($finding)->except('photos')->all())
        ->values()
        ->all();

    $selectedAssetId = $isEdit
        ? ($inspection->isVehicleInspection()
            ? $inspection->vehicle_id
            : $inspection->crane_id)
        : ($assetType === \App\Models\Inspection::ASSET_TYPE_VEHICLE
            ? old('vehicle_id')
            : old('crane_id'));

    $vehicleDefectsUrl = $isEdit
        ? route('inspections.available-defects', $inspection)
        : route('inspections.vehicle-defects', ['vehicle' => '__ID__']);

    $craneDefectsUrl = $isEdit
        ? route('inspections.available-defects', $inspection)
        : route('inspections.crane-defects', ['crane' => '__ID__']);
@endphp

<div class="mx-auto max-w-6xl space-y-6" x-data="inspectionForm({
    assetType: @js($assetType),
    craneType: @js($craneType),
    initialAssetId: @js($selectedAssetId),
    initialFindings: @js($initialFindings),
    isEdit: @js($isEdit),
    vehicleDefectsUrl: @js($vehicleDefectsUrl),
    craneDefectsUrl: @js($craneDefectsUrl),
    defectTypes: @js(
    $defectTypes
        ->map(
            fn($type) => [
                'id' => (string) $type->id,
                'name' => $type->name,
            ],
        )
        ->values(),
),

    inspectionType: @js(old('inspection_type', $isEdit ? $inspection->inspection_type : $inspectionType ?? '')),

    originalInspectionType: @js($isEdit ? $inspection->inspection_type : ''),

    checklistUrl: @js(route('inspections.checklist')),
    checklistGroups: @js($checklistGroups),
    initialChecklistResults: @js(
    $isEdit
        ? $inspection->checklistResults
            ->map(
                fn($result) => [
                    'defect_type_id' => $result->defect_type_id,
                    'title_snapshot' => $result->title_snapshot,
                    'result_code' => $result->result_code,
                    'is_left' => $result->is_left,
                    'is_right' => $result->is_right,
                    'is_correct' => $result->is_correct,
                    'is_incorrect' => $result->is_incorrect,
                    'note' => $result->note,
                ],
            )
            ->values()
        : [],
),
})">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                {{ $isEdit ? 'Edit Inspection' : 'Create Inspection' }}
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Record
                {{ $assetType === \App\Models\Inspection::ASSET_TYPE_VEHICLE ? 'vehicle' : $craneType . ' crane' }}
                inspection information and findings.
            </p>
        </div>

        <!-- <a href="{{ route('inspections.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
            &larr; Back to Inspections
        </a> -->
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <p class="font-semibold text-red-800">Please check the following errors:</p>
            <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" id="inspection-form"
        @submit="submitForm($event)">

        @csrf

        @if ($formMethod !== 'POST')
            @method($formMethod)
        @endif

        <!-- <input x-ref="photoInput" type="file" multiple accept=".jpg,.jpeg,.png,.webp" class="hidden" :name="activeFindingIndex !== null ?
            `findings[${activeFindingIndex}][photos][]` :
            ''" @change="handlePhotos($event, activeFindingIndex)"> -->

        @include('inspections.partials._inspection-information')

        @include('inspections.partials._findings')

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end mt-3">
            <a href="{{ route('inspections.index') }}"
                class="rounded-lg border border-gray-300 px-5 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
                Cancel
            </a>

            <button type="submit" name="save_draft" value="1"
                class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Save Draft
            </button>

            <button type="submit" name="submit_for_review" value="1"
                class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700"
                onclick="return confirm('Save this inspection and submit it for review?')">
                {{ $submitLabel }}
            </button>
        </div>
    </form>

    <!-- @include('inspections.partials._finding-modals') -->
</div>

<script>
    window.inspectionForm = function(config) {
        return {
            assetType: config.assetType,
            craneType: config.craneType,
            assetId: String(config.initialAssetId || ''),
            isEdit: Boolean(config.isEdit),

            vehicleDefectsUrl: config.vehicleDefectsUrl,
            craneDefectsUrl: config.craneDefectsUrl,

            existingDefectsData: [],
            resolvedDefectsData: [],

            defectTypes: config.defectTypes || [],
            selectedDefectTypeId: '',

            loadingDefects: false,

            activeFindingIndex: null,
            detailModalOpen: false,
            newDefectModalOpen: false,

            newDefectDraft: {
                defect_type_id: '',
                title: '',
                description: ''
            },

            newDefectErrors: {},

            inspectionType: config.inspectionType || '',
            originalInspectionType: config.originalInspectionType || '',

            checklistUrl: config.checklistUrl,

            loadingChecklist: false,
            checklistError: '',
            checklistRequestVersion: 0,

            previousAssetId: String(config.initialAssetId || ''),

            // checklistGroups: config.checklistGroups || [],
            initialChecklistResults: config.initialChecklistResults || [],
            checklistResults: [],
            checklistGroups: [],
            checklistResultOptions: [{
                    code: 'N',
                    label: 'Normal'
                },
                {
                    code: 'UF',
                    label: 'Urgent Fix'
                },
                {
                    code: 'NF',
                    label: 'Need Fixing'
                },
                {
                    code: 'NA',
                    label: 'Need Adjust'
                },
                {
                    code: 'Ad',
                    label: 'Added'
                },
                {
                    code: 'T',
                    label: 'Tightened'
                },
                ...(config.assetType === 'crane' ? [{
                    code: 'C',
                    label: 'Cleaned'
                }] : []),
            ],

            checklistSubmitAttempted: false,

            findings: [],

            init() {
                this.findings = (config.initialFindings || []).map(finding => ({
                    ...finding,
                    clientKey: `existing-${finding.id || Date.now()}-${Math.random()}`,
                    photos: [],
                    attachments: finding.attachments || [],
                }));

                this.initializeChecklist(config.checklistGroups || []);

                if (this.assetId) {
                    this.loadDefects();
                }
            },

            initializeChecklist(groups, preserveSavedResults = true) {
                const savedResults = preserveSavedResults ?
                    (this.initialChecklistResults || []) : [];

                let inputIndex = 0;

                this.checklistGroups = (groups || []).map(group => {
                    const items = (group.items || []).map(item => {
                        const saved = savedResults.find(result =>
                            String(result.defect_type_id) === String(group.id) &&
                            result.title_snapshot === item.title
                        );

                        return {
                            inputIndex: inputIndex++,
                            defect_type_id: String(group.id),
                            title: item.title,

                            result_code: saved?.result_code || '',

                            // Vehicle responses
                            is_left: Boolean(saved?.is_left),
                            is_right: Boolean(saved?.is_right),

                            // Crane responses
                            is_correct: Boolean(saved?.is_correct),
                            is_incorrect: Boolean(saved?.is_incorrect),

                            note: saved?.note || '',
                        };
                    });

                    return {
                        id: group.id,
                        name: group.name,
                        items,
                        open: true,
                        completedCount: 0,
                    };
                });

                this.checklistSubmitAttempted = false;
                this.updateChecklistProgress();
            },

            async inspectionTypeChanged() {
                if (this.assetType !== 'crane') {
                    return;
                }

                // A crane checklist requires a valid inspection type.
                if (!this.inspectionType) {
                    this.checklistGroups = [];
                    this.checklistError = '';
                    this.updateChecklistProgress();
                    return;
                }

                await this.loadChecklist();
            },

            async loadChecklist() {
                const requestVersion = ++this.checklistRequestVersion;

                this.loadingChecklist = true;
                this.checklistError = '';

                try {
                    const params = new URLSearchParams({
                        asset_type: this.assetType,
                        crane_type: this.craneType,
                        inspection_type: this.inspectionType,
                    });

                    const response = await fetch(
                        `${this.checklistUrl}?${params.toString()}`, {
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        }
                    );

                    if (!response.ok) {
                        throw new Error('Unable to load the selected inspection checklist.');
                    }

                    const data = await response.json();

                    // Ignore an older response if the user has already changed the type.
                    if (requestVersion !== this.checklistRequestVersion) {
                        return;
                    }

                    const preserveSavedResults =
                        this.isEdit &&
                        this.inspectionType === this.originalInspectionType;

                    this.initializeChecklist(
                        data.checklist_groups || [],
                        preserveSavedResults
                    );

                } catch (error) {
                    if (requestVersion !== this.checklistRequestVersion) {
                        return;
                    }

                    console.error(error);

                    this.checklistGroups = [];
                    this.checklistError =
                        'Unable to load the checklist. Please try again.';

                    this.updateChecklistProgress();

                } finally {
                    if (requestVersion === this.checklistRequestVersion) {
                        this.loadingChecklist = false;
                    }
                }
            },

            get checklistTotalCount() {
                return this.checklistGroups.reduce(
                    (total, group) => total + group.items.length,
                    0
                );
            },

            get checklistCompletedCount() {
                return this.checklistGroups.reduce(
                    (total, group) =>
                    total + group.items.filter(item => Boolean(item.result_code)).length,
                    0
                );
            },

            get checklistMissingCount() {
                return this.checklistTotalCount - this.checklistCompletedCount;
            },

            get checklistProgress() {
                if (this.checklistTotalCount === 0) {
                    return 0;
                }

                return Math.round(
                    (this.checklistCompletedCount / this.checklistTotalCount) * 100
                );
            },

            updateChecklistProgress() {
                this.checklistGroups.forEach(group => {
                    group.completedCount = group.items.filter(
                        item => Boolean(item.result_code)
                    ).length;
                });
            },

            goToFirstMissingChecklistItem() {
                for (const group of this.checklistGroups) {
                    const missingItem = group.items.find(item => !item.result_code);

                    if (missingItem) {
                        group.open = true;

                        this.$nextTick(() => {
                            document
                                .getElementById(`checklist-item-${missingItem.inputIndex}`)
                                ?.scrollIntoView({
                                    behavior: 'smooth',
                                    block: 'center',
                                });
                        });

                        return;
                    }
                }
            },

            async loadDefects() {
                if (!this.assetId) {
                    this.existingDefectsData = [];
                    this.resolvedDefectsData = [];
                    return;
                }

                this.loadingDefects = true;

                try {
                    const isVehicle = this.assetType === 'vehicle';

                    let url = isVehicle ?
                        this.vehicleDefectsUrl :
                        this.craneDefectsUrl;

                    if (!this.isEdit) {
                        url = url.replace('__ID__', encodeURIComponent(this.assetId));
                    } else {
                        const params = new URLSearchParams();

                        if (isVehicle) {
                            params.set('vehicle_id', this.assetId);
                        } else {
                            params.set('crane_id', this.assetId);
                        }

                        url += `?${params.toString()}`;
                    }

                    const response = await fetch(url, {
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    if (!response.ok) {
                        throw new Error('Unable to load asset defects.');
                    }

                    const data = await response.json();

                    this.existingDefectsData = data.existing_defects || [];
                    this.resolvedDefectsData = data.resolved_defects || [];

                    if (
                        !this.selectedDefectTypeId &&
                        this.existingDefectsData.length
                    ) {
                        this.selectedDefectTypeId = String(
                            this.existingDefectsData[0].defect_type_id
                        );
                    }
                } catch (error) {
                    console.error(error);

                    this.existingDefectsData = [];
                    this.resolvedDefectsData = [];

                    alert('Unable to load defects for this asset.');
                } finally {
                    this.loadingDefects = false;
                }
            },

            async assetChanged() {
                if (this.isEdit) {
                    return;
                }

                const newAssetId = this.assetId;

                if (
                    this.findings.length > 0 &&
                    !confirm(
                        'Changing the selected asset will remove the findings selected for the previous asset. Continue?'
                    )
                ) {
                    this.assetId = this.previousAssetId;
                    return;
                }

                this.findings.forEach(finding => {
                    (finding.photos || []).forEach(photo => {
                        if (photo.preview) {
                            URL.revokeObjectURL(photo.preview);
                        }
                    });
                });

                this.previousAssetId = newAssetId;

                this.findings = [];
                this.existingDefectsData = [];
                this.resolvedDefectsData = [];
                this.selectedDefectTypeId = '';

                if (this.assetId) {
                    await this.loadDefects();
                }
            },

            filteredDefects() {
                return [
                    ...this.existingDefectsData,
                    ...this.resolvedDefectsData
                ].filter(defect =>
                    !this.selectedDefectTypeId ||
                    String(defect.defect_type_id) === String(this.selectedDefectTypeId)
                );
            },

            existingDefects() {
                return this.filteredDefects().filter(defect => ['open', 'in_progress'].includes(defect.status));
            },

            resolvedDefects() {
                return this.filteredDefects().filter(defect =>
                    defect.status === 'resolved'
                );
            },

            /**
             * Open the file picker belonging to the active finding.
             * Clear only the input value; the selected File objects remain in finding.photos.
             */
            openPhotoPicker() {
                const index = this.activeFindingIndex;

                if (index === null || !this.findings[index]) {
                    return;
                }

                const input = document.getElementById(`finding-photo-input-${index}`);

                if (!input) {
                    console.error('Photo input was not found for finding:', index);
                    return;
                }

                // Allow the same photograph to be selected again if it was removed.
                input.value = '';
                input.click();
            },

            /**
             * Add selected files to the active finding.
             * DataTransfer keeps the input's FileList synchronized with Alpine's previews.
             */
            handlePhotos(event, index) {
                const finding = this.findings[index];
                const input = event.target;

                if (!finding) {
                    return;
                }

                const selectedFiles = Array.from(input.files || []);
                const previousPhotos = finding.photos || [];
                const savedCount = finding.attachments?.length || 0;

                if (!selectedFiles.length) {
                    return;
                }

                // A finding can have at most five saved and newly selected photographs.
                if (savedCount + previousPhotos.length + selectedFiles.length > 5) {
                    alert('You can add a maximum of 5 photographs per finding.');

                    this.syncPhotoInput(index);
                    return;
                }

                const allowedTypes = [
                    'image/jpeg',
                    'image/png',
                    'image/webp',
                ];

                const invalidFile = selectedFiles.find(file =>
                    !allowedTypes.includes(file.type) ||
                    file.size > 5 * 1024 * 1024
                );

                if (invalidFile) {
                    alert('Please select JPG, PNG, or WebP images up to 5 MB each.');

                    this.syncPhotoInput(index);
                    return;
                }

                // Append the newly selected files without losing earlier selections.
                selectedFiles.forEach(file => {
                    finding.photos.push({
                        key: `${file.name}-${file.size}-${file.lastModified}-${Math.random()}`,
                        file: file,
                        name: file.name,
                        preview: URL.createObjectURL(file),
                    });
                });

                this.syncPhotoInput(index);
            },

            /**
             * Synchronize the browser file input with the finding's current photo list.
             * This is also used after removing a photograph.
             */
            syncPhotoInput(index) {
                const input = document.getElementById(`finding-photo-input-${index}`);
                const finding = this.findings[index];

                if (!input || !finding) {
                    return;
                }

                const transfer = new DataTransfer();

                (finding.photos || []).forEach(photo => {
                    if (photo.file instanceof File) {
                        transfer.items.add(photo.file);
                    }
                });

                input.files = transfer.files;
            },

            /**
             * Remove one selected photograph without affecting the other photographs.
             */
            removePhoto(findingIndex, photoIndex) {
                const finding = this.findings[findingIndex];

                if (!finding || !finding.photos?.[photoIndex]) {
                    return;
                }

                const [removedPhoto] = finding.photos.splice(photoIndex, 1);

                // Release the temporary browser preview URL.
                if (removedPhoto.preview) {
                    URL.revokeObjectURL(removedPhoto.preview);
                }

                this.syncPhotoInput(findingIndex);
            },

            isSelected(defectId) {
                return this.findings.some(finding =>
                    finding.defect_source === 'existing' &&
                    String(finding.asset_defect_id) === String(defectId)
                );
            },

            selectExistingDefect(defect) {
                if (this.isSelected(defect.id)) {
                    this.findings = this.findings.filter(finding =>
                        !(
                            finding.defect_source === 'existing' &&
                            String(finding.asset_defect_id) === String(defect.id)
                        )
                    );
                    return;
                }

                this.findings.push(this.makeFinding({
                    defect_source: 'existing',
                    asset_defect_id: defect.id,
                    defect_type_id: defect.defect_type_id,
                    title: defect.title,
                    description: defect.description || ''
                }));
            },

            selectRecurrence(defect) {
                if (this.findings.some(finding =>
                        finding.defect_source === 'recurrence' &&
                        String(finding.recurrence_of_defect_id) === String(defect.id)
                    )) {
                    return;
                }

                this.findings.push(this.makeFinding({
                    defect_source: 'recurrence',
                    recurrence_of_defect_id: defect.id,
                    defect_type_id: defect.defect_type_id,
                    title: defect.title,
                    description: defect.description || ''
                }));
            },

            makeFinding(data) {
                return {
                    clientKey: `new-${Date.now()}-${Math.random()}`,
                    id: null,
                    defect_source: data.defect_source,
                    asset_defect_id: data.asset_defect_id || '',
                    recurrence_of_defect_id: data.recurrence_of_defect_id || '',
                    defect_type_id: String(data.defect_type_id || ''),
                    title: data.title || '',
                    description: data.description || '',
                    before_description: '',
                    severity: '',
                    inspector_note: '',
                    recommendation: '',
                    requires_maintenance: false,
                    photos: [],
                    attachments: []
                };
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
                    this.newDefectErrors.defect_type_id = 'Select a defect type.';
                }

                if (!title) {
                    this.newDefectErrors.title = 'Enter a defect title.';
                }

                if (Object.keys(this.newDefectErrors).length) return;

                this.findings.push(this.makeFinding({
                    defect_source: 'new',
                    defect_type_id: typeId,
                    title,
                    description: this.newDefectDraft.description.trim()
                }));

                this.selectedDefectTypeId = typeId;
                this.newDefectModalOpen = false;
            },

            getFindingStatus(finding) {
                const complete =
                    finding.defect_type_id &&
                    finding.title.trim() &&
                    finding.before_description.trim() &&
                    finding.severity;

                return complete ? 'completed' : 'needed';
            },

            get completedCount() {
                return this.findings.filter(finding =>
                    this.getFindingStatus(finding) === 'completed'
                ).length;
            },

            openFinding(index) {
                this.activeFindingIndex = index;
                this.detailModalOpen = true;
            },

            closeFindingModal() {
                this.detailModalOpen = false;
                this.activeFindingIndex = null;
            },

            removeFinding(index) {
                this.findings.splice(index, 1);
            },

            submitForm(event) {

                if (this.loadingChecklist) {
                    event.preventDefault();

                    alert('Please wait until the inspection checklist finishes loading.');

                    return;
                }

                const submitButton = event.submitter;

                // Drafts may be saved with incomplete checklist answers.
                if (submitButton?.name !== 'submit_for_review') {
                    return;
                }

                this.checklistSubmitAttempted = true;
                this.updateChecklistProgress();

                if (this.checklistTotalCount === 0) {
                    event.preventDefault();

                    alert(
                        'This asset type has no checklist titles. Please configure the checklist before submitting.'
                    );

                    return;
                }

                if (this.checklistMissingCount > 0) {
                    event.preventDefault();

                    this.goToFirstMissingChecklistItem();

                    alert(
                        `Please select an inspection result for all checklist items. ${this.checklistMissingCount} item(s) are incomplete.`
                    );
                }
            },
        };
    };
</script>
