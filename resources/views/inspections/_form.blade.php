@php
    $isEdit = $inspection !== null;

    $initialFindings = old('findings');

    if ($initialFindings === null) {
        $initialFindings = $isEdit
            ? $inspection->findings->map(fn($finding) => [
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
                'attachments' => $finding->attachments->map(fn($attachment) => [
                    'id' => $attachment->id,
                    'name' => $attachment->file_name,
                    'url' => asset('storage/' . $attachment->file_path),
                ])->values(),
            ])->values()->all()
            : [];
    }

    $initialFindings = collect($initialFindings)->map(function ($finding) {
        return collect($finding)->except('photos')->all();
    })->values()->all();

    $selectedVehicleId = old(
        'vehicle_id',
        $inspection?->vehicle_id
    );
@endphp

<div class="mx-auto max-w-6xl space-y-6" x-data="inspectionForm({
        initialVehicleId: @js($selectedVehicleId),
        initialFindings: @js($initialFindings),
        defectTypes: @js($defectTypes->map(fn($type) => [
            'id' => (string) $type->id,
            'name' => $type->name,
        ])->values()),
        defectsUrl: @js(url('/vehicles'))
    })">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                {{ $isEdit ? 'Edit Inspection' : 'Create Inspection' }}
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Record vehicle inspection information and findings.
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

    <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" id="inspection-form">

        @csrf

        @if ($formMethod !== 'POST')
            @method($formMethod)
        @endif

        <input x-ref="photoInput" type="file" multiple accept=".jpg,.jpeg,.png,.webp" class="hidden" :name="activeFindingIndex !== null
        ? `findings[${activeFindingIndex}][photos][]`
        : ''" @change="handlePhotos($event, activeFindingIndex)">

        @include('inspections.partials._inspection-information')

        @include('inspections.partials._findings')

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end mt-3">
            <a href="{{ route('inspections.index') }}"
                class="rounded-lg border border-gray-300 px-5 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
                Cancel
            </a>

            <button type="submit"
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

    @include('inspections.partials._finding-modals')
</div>

<script>
    window.inspectionForm = function (config) {
        return {
            vehicleId: String(config.initialVehicleId || ''),
            defects: [],
            defectTypes: config.defectTypes || [],
            selectedDefectTypeId: '',
            loadingDefects: false,
            findings: [],
            activeFindingIndex: null,
            detailModalOpen: false,
            newDefectModalOpen: false,
            newDefectDraft: {
                defect_type_id: '',
                title: '',
                description: ''
            },
            newDefectErrors: {},

            init() {
                this.findings = (config.initialFindings || []).map((finding, index) => ({
                    ...finding,
                    clientKey: `initial-${index}`,
                    requires_maintenance: Boolean(finding.requires_maintenance),
                    photos: [],
                    attachments: finding.attachments || []
                }));

                if (this.vehicleId) {
                    this.loadDefects();
                }
            },

            async loadDefects() {
                if (!this.vehicleId) {
                    this.defects = [];
                    return;
                }

                this.loadingDefects = true;

                try {
                    const response = await fetch(
                        `${config.defectsUrl}/${this.vehicleId}/available-defects`,
                        {
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        }
                    );

                    if (!response.ok) {
                        throw new Error('Unable to load vehicle defects.');
                    }

                    this.defects = await response.json();

                    if (
                        !this.selectedDefectTypeId &&
                        this.defects.length
                    ) {
                        this.selectedDefectTypeId = String(
                            this.defects[0].defect_type_id
                        );
                    }
                } catch (error) {
                    console.error(error);
                    this.defects = [];
                    alert('Unable to load defects for this vehicle.');
                } finally {
                    this.loadingDefects = false;
                }
            },

            async vehicleChanged() {
                this.defects = [];
                this.findings = [];
                this.selectedDefectTypeId = '';

                if (this.vehicleId) {
                    await this.loadDefects();
                }
            },

            filteredDefects() {
                return this.defects.filter(defect =>
                    !this.selectedDefectTypeId ||
                    String(defect.defect_type_id) === String(this.selectedDefectTypeId)
                );
            },

            existingDefects() {
                return this.filteredDefects().filter(defect =>
                    ['open', 'in_progress'].includes(defect.status)
                );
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
                const submitButton = event.submitter;

                if (submitButton?.name === 'submit_for_review') {
                    const incomplete = this.findings.some(finding =>
                        this.getFindingStatus(finding) !== 'completed'
                    );

                    if (incomplete) {
                        event.preventDefault();
                        alert('Complete the required details for every finding before submitting.');
                    }
                }
            }
        };
    };
</script>