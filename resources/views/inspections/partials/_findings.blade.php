<section class="mt-5 overflow-hidden rounded-xl bg-white shadow-sm">
    <div
        class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="font-semibold text-gray-900">Inspection Findings</h2>
            <p class="mt-1 text-sm text-gray-500">
                Select vehicle defects and record the details observed during this inspection.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">
                <span x-text="findings.length"></span> selected
            </span>
            <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700">
                <span x-text="completedCount"></span> completed
            </span>
        </div>
    </div>

    <div class="space-y-6 p-5 sm:p-6">
        <div x-show="!vehicleId" class="py-8 text-center">
            <p class="text-sm font-medium text-gray-700">Select a vehicle first</p>
            <p class="mt-1 text-xs text-gray-500">Its registered defects will appear here.</p>
        </div>

        <div x-show="vehicleId && loadingDefects"
            class="flex items-center justify-center gap-3 py-8 text-sm text-gray-500">
            <svg class="h-5 w-5 animate-spin text-blue-600" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
            </svg>
            Loading vehicle defects...
        </div>

        <div x-show="vehicleId && !loadingDefects" x-cloak class="space-y-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="w-full sm:max-w-md">
                    <label for="finding-defect-type" class="mb-1.5 block text-sm font-medium text-gray-700">
                        Filter by Defect Type
                    </label>

                    <select id="finding-defect-type" x-model="selectedDefectTypeId"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 focus:border-gray-500 focus:outline-none">
                        <option value="">All defect types</option>
                        <template x-for="type in defectTypes" :key="type.id">
                            <option :value="type.id" x-text="type.name"></option>
                        </template>
                    </select>
                </div>

                <button type="button" @click="addNewDefect()"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-gray-800">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5" />
                    </svg>
                    Register New Defect
                </button>
            </div>

            <div>
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-medium text-gray-700">Available Vehicle Defects</h3>
                    <span class="text-xs text-gray-500" x-text="existingDefects().length + ' defects'"></span>
                </div>

                <div class="max-h-[260px] overflow-y-auto overscroll-contain pr-2">
                    <div class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                        <template x-for="defect in existingDefects()" :key="'existing-' + defect.id">
                            <label class="flex cursor-pointer items-start gap-3">
                                <input type="checkbox" :checked="isSelected(defect.id)"
                                    @change="selectExistingDefect(defect)"
                                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-gray-300 text-blue-600 focus:ring-blue-500">

                                <div class="min-w-0 flex-1">
                                    <p class="break-words text-sm font-medium leading-5 text-gray-900"
                                        x-text="defect.title"></p>

                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                                        <span class="text-gray-500"
                                            x-text="(defect.occurrences_count || 1) + ' occurrences'"></span>
                                        <span class="text-gray-300">·</span>

                                        <span x-show="defect.status === 'open'"
                                            class="font-medium text-amber-700">Open</span>
                                        <span x-show="defect.status === 'in_progress'"
                                            class="font-medium text-blue-700">In Progress</span>
                                    </div>

                                    <p x-show="defect.description"
                                        class="mt-1 line-clamp-2 text-xs leading-5 text-gray-500"
                                        x-text="defect.description"></p>

                                    <div x-show="defect.has_unresolved_occurrence"
                                        class="mt-2 inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-1 text-xs font-medium text-amber-700">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 9v3m0 4h.01M10.3 3.9 2.7 17.1A2 2 0 0 0 4.4 20h15.2a2 2 0 0 0 1.7-2.9L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                                        </svg>
                                        Already reported
                                    </div>
                                </div>
                            </label>
                        </template>
                    </div>
                </div>

                <div x-show="existingDefects().length === 0" class="py-6 text-center">
                    <p class="text-sm font-medium text-gray-700">No unresolved defects in this category</p>
                    <p class="mt-1 text-xs text-gray-500">You can register a new defect or select a resolved defect as a
                        recurrence.</p>
                </div>
            </div>

            <div x-show="resolvedDefects().length > 0">
                <div class="mb-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-medium text-gray-700">
                            Resolved Defect History
                        </h3>

                        <span class="text-xs text-gray-500" x-text="resolvedDefects().length + ' defects'">
                        </span>
                    </div>

                    <p class="mt-1 text-xs text-gray-500">
                        Select a resolved defect only when the same problem has occurred again.
                    </p>
                </div>

                <div
                    class="max-h-[220px] overflow-y-auto overscroll-contain rounded-lg border border-gray-100 p-3 pr-2">
                    <div class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                        <template x-for="defect in resolvedDefects()" :key="'resolved-' + defect.id">
                            <label class="flex cursor-pointer items-start gap-3">
                                <input type="checkbox" :checked="findings.some(f =>
                            f.defect_source === 'recurrence' &&
                            String(f.recurrence_of_defect_id) === String(defect.id)
                        )" :disabled="findings.some(f =>
                            f.defect_source === 'recurrence' &&
                            String(f.recurrence_of_defect_id) === String(defect.id)
                        )" @change="selectRecurrence(defect)"
                                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-gray-300 text-blue-600 focus:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-50">

                                <div class="min-w-0 flex-1">
                                    <p class="break-words text-sm font-medium leading-5 text-gray-900"
                                        x-text="defect.title">
                                    </p>

                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                                        <span class="text-gray-500"
                                            x-text="(defect.occurrences_count || 1) + ' occurrences'">
                                        </span>

                                        <span class="text-gray-300">·</span>

                                        <span class="font-medium text-green-700">
                                            Resolved
                                        </span>
                                    </div>

                                    <p x-show="defect.description"
                                        class="mt-1 line-clamp-2 text-xs leading-5 text-gray-500"
                                        x-text="defect.description">
                                    </p>

                                    <span x-show="findings.some(f =>
                                f.defect_source === 'recurrence' &&
                                String(f.recurrence_of_defect_id) === String(defect.id)
                            )" class="mt-2 inline-flex items-center gap-1 rounded-full bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="m5 12 4 4L19 6" />
                                        </svg>
                                        Selected as recurrence
                                    </span>
                                </div>
                            </label>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- Selected Findings Section --}}
        <div class="border-t border-gray-100 pt-5">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900">Selected Findings</h3>
                    <p class="mt-1 text-xs text-gray-500">Use the edit icon to complete or update inspection details.
                    </p>
                </div>
                <span class="text-xs text-gray-500" x-text="findings.length + ' selected'"></span>
            </div>

            <div x-show="findings.length === 0"
                class="rounded-lg border border-dashed border-gray-300 px-4 py-10 text-center">
                <p class="text-sm font-medium text-gray-700">No findings selected</p>
                <p class="mt-1 text-sm text-gray-500">Select an available defect or register a new one.</p>
            </div>

            <div class="space-y-3">
                <template x-for="(finding, index) in findings" :key="finding.clientKey">
                    <div class="finding-item rounded-lg border border-gray-200 p-4">
                        <input type="hidden" :name="`findings[${index}][id]`" :value="finding.id || ''">
                        <input type="hidden" :name="`findings[${index}][defect_source]`" :value="finding.defect_source">
                        <input type="hidden" :name="`findings[${index}][asset_defect_id]`"
                            :value="finding.asset_defect_id">
                        <input type="hidden" :name="`findings[${index}][recurrence_of_defect_id]`"
                            :value="finding.recurrence_of_defect_id">
                        <input type="hidden" :name="`findings[${index}][defect_type_id]`"
                            :value="finding.defect_type_id">
                        <input type="hidden" :name="`findings[${index}][title]`" :value="finding.title">
                        <input type="hidden" :name="`findings[${index}][description]`" :value="finding.description">
                        <input type="hidden" :name="`findings[${index}][before_description]`"
                            :value="finding.before_description">
                        <input type="hidden" :name="`findings[${index}][severity]`" :value="finding.severity">
                        <input type="hidden" :name="`findings[${index}][inspector_note]`"
                            :value="finding.inspector_note">
                        <input type="hidden" :name="`findings[${index}][recommendation]`"
                            :value="finding.recommendation">
                        <input type="hidden" :name="`findings[${index}][requires_maintenance]`"
                            :value="finding.requires_maintenance ? 1 : 0">

                        <input type="file" multiple accept="image/jpeg,image/png,image/webp"
                            :name="`findings[${index}][photos][]`" :data-photo-index="index"
                            @change="handlePhotos($event, activeFindingIndex)" class="hidden">

                        {{-- Badges, Edit icon, Remove icon --}}
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="break-words text-sm font-semibold text-gray-900" x-text="finding.title"></p>

                                <p class="mt-1 text-xs text-gray-500"
                                    x-text="defectTypes.find(t => String(t.id) === String(finding.defect_type_id))?.name || 'Defect type'">
                                </p>

                                <span x-show="finding.defect_source === 'existing'"
                                    class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">
                                    Open
                                </span>

                                <span x-show="finding.defect_source === 'new'"
                                    class="rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700">
                                    New
                                </span>

                                <span x-show="finding.defect_source === 'recurrence'"
                                    class="rounded-full bg-purple-50 px-2 py-0.5 text-xs font-medium text-purple-700">
                                    Recurrence
                                </span>
                            </div>

                            {{-- Status badges --}}
                            <div class="flex shrink-0 items-center gap-2">
                                <span x-show="getFindingStatus(finding) === 'completed'"
                                    class="inline-flex whitespace-nowrap rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                    Details Completed
                                </span>

                                <span x-show="getFindingStatus(finding) !== 'completed'"
                                    class="inline-flex whitespace-nowrap rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                    Details Needed
                                </span>


                            </div>

                            {{-- Actions --}}
                            <div class="flex shrink-0 items-center gap-1">
                                <button type="button" @click="openFinding(index)" title="Edit finding details"
                                    class="rounded-lg p-2 text-gray-500 transition hover:bg-gray-100 hover:text-gray-900">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m16.5 3.5 4 4L8 20H4v-4L16.5 3.5Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.5 5.5 4 4" />
                                    </svg>
                                </button>

                                <button type="button" @click="removeFinding(index)" title="Remove finding"
                                    class="rounded-lg p-2 text-gray-400 transition hover:bg-red-50 hover:text-red-600">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</section>