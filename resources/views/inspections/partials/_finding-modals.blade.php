<div>
    {{-- Photo inputs are associated with the main inspection form.
         Keep a stable Alpine key for each finding so file selections
         do not accidentally move to another finding when the list changes. 
    --}}
    <template x-for="(finding, index) in findings" :key="finding.clientKey">
        <input type="file" multiple accept=".jpg,.jpeg,.png,.webp" class="hidden" :id="`finding-photo-input-${index}`"
            :name="`findings[${index}][photos][]`" form="inspection-form" @change="handlePhotos($event, index)">
    </template>

    {{-- Register New Defect --}}
    <div x-show="newDefectModalOpen" x-cloak x-transition.opacity @keydown.escape.window="newDefectModalOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/40 p-4">
        <div @click.outside="newDefectModalOpen = false" x-transition
            class="my-auto w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-xl">
            <div class="flex items-start justify-between border-b border-gray-100 px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Register New Defect</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Add a new defect observed on the selected asset.
                    </p>
                </div>

                <button type="button" @click="newDefectModalOpen = false"
                    class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700" aria-label="Close modal">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>

            <div class="space-y-4 px-5 py-5 sm:px-6">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700">
                        Defect Type *
                    </label>

                    <select x-model="newDefectDraft.defect_type_id"
                        class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">
                        <option value="">Select defect type</option>

                        <template x-for="type in defectTypes" :key="type.id">
                            <option :value="type.id" x-text="type.name"></option>
                        </template>
                    </select>

                    <p x-show="newDefectErrors.defect_type_id" x-text="newDefectErrors.defect_type_id"
                        class="mt-1 text-xs text-red-600"></p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700">
                        Defect Title *
                    </label>

                    <input type="text" x-model="newDefectDraft.title" maxlength="200"
                        placeholder="e.g. Engine overheating"
                        class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">

                    <p x-show="newDefectErrors.title" x-text="newDefectErrors.title" class="mt-1 text-xs text-red-600">
                    </p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700">
                        Defect Description
                        <span class="font-normal text-gray-400">(Optional)</span>
                    </label>

                    <textarea x-model="newDefectDraft.description" rows="3" placeholder="Describe the problem..."
                        class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none"></textarea>
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-gray-100 bg-gray-50 px-5 py-4 sm:px-6">
                <button type="button" @click="newDefectModalOpen = false"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">
                    Cancel
                </button>

                <button type="button" @click="saveNewDefect()"
                    class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                    Add to Findings
                </button>
            </div>
        </div>
    </div>

    {{-- Finding Details --}}
    <div x-show="detailModalOpen" x-cloak x-transition.opacity @keydown.escape.window="closeFindingModal()"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/40 p-4">
        <div x-transition class="my-auto max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-xl bg-white shadow-xl">
            <template x-if="activeFindingIndex !== null && findings[activeFindingIndex]">
                <div>
                    <div
                        class="sticky top-0 z-10 flex items-start justify-between border-b border-gray-100 bg-white px-5 py-4 sm:px-6">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">
                                Finding Details
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                Record the condition observed during this asset inspection.
                            </p>
                        </div>

                        <button type="button" @click="closeFindingModal()"
                            class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700"
                            aria-label="Close finding details">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m6 6 12 12M18 6 6 18" />
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-5 px-5 py-5 sm:px-6">
                        {{-- Selected defect summary --}}
                        <div class="rounded-lg bg-gray-50 p-3">
                            <p class="text-xs text-gray-500">Selected defect</p>

                            <p class="mt-1 font-semibold text-gray-900" x-text="findings[activeFindingIndex].title"></p>

                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <span class="text-xs text-gray-500"
                                    x-text="defectTypes.find(t => String(t.id) === String(findings[activeFindingIndex].defect_type_id))?.name || 'Defect type'"></span>

                                <span x-show="findings[activeFindingIndex].defect_source === 'new'"
                                    class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-700">
                                    New
                                </span>

                                <span x-show="findings[activeFindingIndex].defect_source === 'recurrence'"
                                    class="rounded-full bg-purple-100 px-2 py-0.5 text-xs font-medium text-purple-700">
                                    Recurrence
                                </span>

                                <span x-show="findings[activeFindingIndex].defect_source === 'existing'"
                                    class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700">
                                    Existing
                                </span>
                            </div>
                        </div>

                        {{-- Finding title --}}
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Finding Title *
                            </label>

                            <input type="text" x-model="findings[activeFindingIndex].title" maxlength="200"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none">
                        </div>

                        {{-- Defect description --}}
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Defect Description
                            </label>

                            <textarea x-model="findings[activeFindingIndex].description" rows="2"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none"></textarea>
                        </div>

                        {{-- Before maintenance description --}}
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Before-Maintenance Description *
                            </label>

                            <textarea x-model="findings[activeFindingIndex].before_description" rows="3"
                                placeholder="Describe the actual condition observed during this inspection..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none"></textarea>
                        </div>

                        {{-- Severity and maintenance requirement --}}
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Severity <span class="text-red-500">*</span>
                            </label>

                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="findings[activeFindingIndex].severity = 'low'"
                                    :class="findings[activeFindingIndex].severity === 'low' ?
                                        'border-green-600 bg-green-50 text-green-700 ring-2 ring-green-100' :
                                        'border-gray-200 bg-white text-gray-600 hover:bg-green-50 hover:text-green-700'"
                                    class="rounded-full border px-4 py-2 text-xs font-semibold transition">
                                    Low
                                </button>

                                <button type="button" @click="findings[activeFindingIndex].severity = 'medium'"
                                    :class="findings[activeFindingIndex].severity === 'medium' ?
                                        'border-yellow-500 bg-yellow-50 text-yellow-700 ring-2 ring-yellow-100' :
                                        'border-gray-200 bg-white text-gray-600 hover:bg-yellow-50 hover:text-yellow-700'"
                                    class="rounded-full border px-4 py-2 text-xs font-semibold transition">
                                    Medium
                                </button>

                                <button type="button" @click="findings[activeFindingIndex].severity = 'high'"
                                    :class="findings[activeFindingIndex].severity === 'high' ?
                                        'border-orange-500 bg-orange-50 text-orange-700 ring-2 ring-orange-100' :
                                        'border-gray-200 bg-white text-gray-600 hover:bg-orange-50 hover:text-orange-700'"
                                    class="rounded-full border px-4 py-2 text-xs font-semibold transition">
                                    High
                                </button>

                                <button type="button" @click="findings[activeFindingIndex].severity = 'critical'"
                                    :class="findings[activeFindingIndex].severity === 'critical' ?
                                        'border-red-600 bg-red-50 text-red-700 ring-2 ring-red-100' :
                                        'border-gray-200 bg-white text-gray-600 hover:bg-red-50 hover:text-red-700'"
                                    class="rounded-full border px-4 py-2 text-xs font-semibold transition">
                                    Critical
                                </button>

                                <label
                                    class="ml-0 inline-flex cursor-pointer items-center gap-2 rounded-full border px-3 py-2 transition sm:ml-auto"
                                    :class="findings[activeFindingIndex].requires_maintenance ?
                                        'border-red-300 bg-red-50 text-red-700 ring-2 ring-red-100' :
                                        'border-gray-200 bg-white text-gray-600 hover:bg-gray-50'">
                                    <input type="checkbox" x-model="findings[activeFindingIndex].requires_maintenance"
                                        class="h-4 w-4 rounded border-gray-300 text-red-600 focus:ring-red-500">

                                    <span class="whitespace-nowrap text-xs font-semibold">
                                        Requires Maintenance
                                    </span>
                                </label>
                            </div>
                        </div>

                        {{-- Inspector note --}}
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Inspector Note
                            </label>

                            <textarea x-model="findings[activeFindingIndex].inspector_note" rows="2"
                                placeholder="Additional observations..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none"></textarea>
                        </div>

                        {{-- Recommendation --}}
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                Recommendation
                            </label>

                            <textarea x-model="findings[activeFindingIndex].recommendation" rows="2" placeholder="Recommended action..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none"></textarea>
                        </div>

                        {{-- Inspection photographs --}}
                        <div>
                            <div class="mb-2 flex items-center justify-between">
                                <label class="block text-sm font-medium text-gray-700">
                                    Inspection Photographs
                                </label>

                                <span class="text-xs text-gray-500">
                                    Maximum 5 images per finding
                                </span>
                            </div>

                            <button type="button" @click.prevent.stop="openPhotoPicker()"
                                class="flex w-full items-center justify-center gap-2 rounded-lg border border-dashed border-gray-300 px-4 py-5 text-sm font-medium text-gray-600 transition hover:border-gray-400 hover:bg-gray-50">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M4 16.5V19a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-2.5M12 15V4m0 0L8 8m4-4 4 4" />
                                </svg>

                                Add photographs
                            </button>

                            <div class="mt-3 space-y-2">
                                {{-- Previously uploaded photographs --}}
                                <template x-for="attachment in findings[activeFindingIndex].attachments || []"
                                    :key="'attachment-' + attachment.id">
                                    <div
                                        class="flex items-center justify-between rounded-lg border border-gray-200 px-3 py-2">
                                        <a :href="attachment.url" target="_blank" rel="noopener noreferrer"
                                            class="truncate text-sm text-blue-700 hover:underline"
                                            x-text="attachment.name"></a>

                                        <span class="text-xs text-gray-400">Uploaded</span>
                                    </div>
                                </template>

                                {{-- Newly selected photographs --}}
                                <template x-for="(photo, photoIndex) in findings[activeFindingIndex].photos || []"
                                    :key="photo.key">
                                    <div class="flex items-center gap-3 rounded-lg border border-gray-200 p-2">
                                        <img :src="photo.preview" alt="Selected inspection photograph"
                                            class="h-12 w-12 rounded-md object-cover">

                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-medium text-gray-700" x-text="photo.name">
                                            </p>

                                            <p class="text-xs text-blue-600">
                                                Not uploaded yet
                                            </p>
                                        </div>

                                        <button type="button" @click="removePhoto(activeFindingIndex, photoIndex)"
                                            class="rounded-lg p-2 text-gray-400 transition hover:bg-red-50 hover:text-red-600"
                                            title="Remove photograph">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    stroke-width="1.8" d="M6 6l12 12M18 6L6 18" />
                                            </svg>
                                        </button>
                                    </div>
                                </template>
                            </div>

                            <p class="mt-1 text-xs text-gray-500">
                                JPG, PNG or WebP. Maximum 5 MB per image.
                            </p>
                        </div>
                    </div>

                    {{-- Modal footer --}}
                    <div
                        class="sticky bottom-0 flex justify-end gap-3 border-t border-gray-100 bg-gray-50 px-5 py-4 sm:px-6">
                        <button type="button" @click="closeFindingModal()"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">
                            Close
                        </button>

                        <button type="button" @click="closeFindingModal()"
                            class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                            Save Finding
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
