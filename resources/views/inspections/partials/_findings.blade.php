<div class="space-y-5">

    {{-- Checklist loading --}}
    <div x-show="loadingChecklist" x-cloak
        class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-700 mt-3">
        <div class="flex items-center gap-2">
            <svg class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
            </svg>

            Loading inspection checklist...
        </div>
    </div>

    {{-- Checklist error --}}
    <div x-show="checklistError" x-cloak
        class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 mt-3" x-text="checklistError"></div>

    {{-- No inspection type selected --}}
    <div x-show="assetType === 'crane' && !inspectionType && !loadingChecklist" x-cloak
        class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm text-gray-600 mt-3">
        Select an inspection type to load the corresponding crane checklist.
    </div>

    {{-- Empty checklist --}}
    <div x-show="
            !loadingChecklist &&
            !checklistError &&
            checklistGroups.length === 0 &&
            !(assetType === 'crane' && !inspectionType)
        "
        x-cloak class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 mt-3">
        No checklist items have been configured for this selection.
    </div>

    {{-- Checklist content: header and groups --}}
    <div x-show="
            !loadingChecklist &&
            !checklistError &&
            checklistGroups.length > 0
        "
        x-cloak class="space-y-5">

        {{-- Checklist header --}}
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white mt-3">

            <div class="p-4 sm:p-6">

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">
                            Inspection Checklist
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            Select one inspection result for every item. Left and Right are optional.
                        </p>
                    </div>

                    <div class="text-sm font-medium text-gray-700">
                        <span x-text="checklistCompletedCount"></span>
                        /
                        <span x-text="checklistTotalCount"></span>
                        completed
                    </div>

                </div>

                {{-- Result code legend --}}
                <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-gray-100 pt-3">

                    <span class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                        Result codes:
                    </span>

                    <span class="text-xs text-gray-600">
                        <strong class="text-emerald-700">N</strong> Normal
                    </span>

                    <span class="text-xs text-gray-600">
                        <strong class="text-red-700">UF</strong> Urgent Fix
                    </span>

                    <span class="text-xs text-gray-600">
                        <strong class="text-orange-700">NF</strong> Need Fixing
                    </span>

                    <span class="text-xs text-gray-600">
                        <strong class="text-amber-700">NA</strong> Need Adjust
                    </span>

                    <span class="text-xs text-gray-600">
                        <strong class="text-blue-700">Ad</strong> Added
                    </span>

                    <span class="text-xs text-gray-600">
                        <strong class="text-violet-700">T</strong> Tightened
                    </span>

                    @if ($assetType === \App\Models\Inspection::ASSET_TYPE_CRANE)
                        <span class="text-xs text-gray-600">
                            <strong class="text-teal-700">C</strong> Cleaned
                        </span>
                    @endif

                </div>

                {{-- Overall progress --}}
                <div class="mt-4">

                    <div class="h-2 overflow-hidden rounded-full bg-gray-100">
                        <div class="h-full rounded-full bg-blue-600 transition-all duration-300"
                            :style="`width: ${checklistProgress}%`"></div>
                    </div>

                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">

                        <span x-text="`${checklistProgress}% completed`"></span>

                        <span x-show="checklistMissingCount > 0" class="font-medium text-amber-700"
                            x-text="`${checklistMissingCount} item(s) still need a result`"></span>

                        <span x-show="checklistMissingCount === 0 && checklistTotalCount > 0"
                            class="font-medium text-green-700">
                            All checklist items have a result.
                        </span>

                    </div>

                </div>

                {{-- Missing-item summary --}}
                <div x-show="checklistSubmitAttempted && checklistMissingCount > 0" x-cloak
                    class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3">
                    <p class="text-sm font-semibold text-red-800">
                        Some checklist items are incomplete.
                    </p>

                    <p class="mt-1 text-sm text-red-700">
                        Select a result for every item before submitting this inspection for review.
                    </p>

                    <button type="button" @click="goToFirstMissingChecklistItem()"
                        class="mt-2 text-sm font-semibold text-red-800 underline hover:text-red-900">
                        Go to the first incomplete item
                    </button>
                </div>

            </div>
        </section>

        {{-- Checklist groups --}}
        <template x-for="(group, groupIndex) in checklistGroups" :key="group.id">
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white"
                :id="`checklist-group-${group.id}`">

                {{-- Group heading --}}
                <button type="button" @click="group.open = !group.open"
                    class="flex w-full items-center justify-between gap-3 px-4 py-4 text-left hover:bg-gray-50 sm:px-6">

                    <div class="min-w-0">

                        <h3 class="font-semibold text-gray-900" x-text="group.name"></h3>

                        <p class="mt-1 text-xs text-gray-500">
                            <span x-text="group.completedCount"></span>
                            /
                            <span x-text="group.items.length"></span>
                            completed
                        </p>

                    </div>

                    <div class="flex shrink-0 items-center gap-3">

                        <span class="rounded-full px-2.5 py-1 text-xs font-medium"
                            :class="group.completedCount === group.items.length ?
                                'bg-green-100 text-green-700' :
                                'bg-amber-100 text-amber-700'"
                            x-text="group.completedCount === group.items.length
                                ? 'Complete'
                                : 'In progress'"></span>

                        <svg class="h-5 w-5 text-gray-500 transition-transform" :class="group.open ? 'rotate-180' : ''"
                            viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path d="m5 7.5 5 5 5-5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>

                    </div>

                </button>

                {{-- Group items --}}
                <div x-show="group.open" x-transition>

                    <div class="divide-y divide-gray-100 border-t border-gray-100">

                        <template x-for="item in group.items" :key="item.inputIndex">
                            <article class="px-4 py-5 sm:px-6" :id="`checklist-item-${item.inputIndex}`">

                                <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-6">

                                    {{-- Defect title --}}
                                    <div class="lg:col-span-3">

                                        <div class="flex items-start gap-2">

                                            <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full"
                                                :class="item.result_code ?
                                                    'bg-green-500' :
                                                    'bg-amber-500'"></span>

                                            <div>

                                                <h4 class="text-sm font-semibold text-gray-900" x-text="item.title">
                                                </h4>

                                                <p x-show="checklistSubmitAttempted && !item.result_code" x-cloak
                                                    class="mt-1 text-xs font-medium text-red-600">
                                                    Result is required.
                                                </p>

                                            </div>

                                        </div>

                                    </div>

                                    {{-- Result selection --}}
                                    <div class="lg:col-span-5">

                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Inspection result
                                        </p>

                                        <div class="grid gap-1.5"
                                            :class="assetType === 'crane'
                                                ?
                                                'grid-cols-7' :
                                                'grid-cols-6'">

                                            <template x-for="option in checklistResultOptions" :key="option.code">
                                                <label
                                                    class="flex min-w-0 cursor-pointer items-center justify-center rounded-md border px-1 py-2 text-xs font-medium transition-colors"
                                                    :class="{
                                                        'border-emerald-500 bg-emerald-50 text-emerald-700 ring-1 ring-emerald-500': item
                                                            .result_code === option.code && option.code === 'N',
                                                    
                                                        'border-red-500 bg-red-50 text-red-700 ring-1 ring-red-500': item
                                                            .result_code === option.code && option.code === 'UF',
                                                    
                                                        'border-orange-500 bg-orange-50 text-orange-700 ring-1 ring-orange-500': item
                                                            .result_code === option.code && option.code === 'NF',
                                                    
                                                        'border-amber-500 bg-amber-50 text-amber-700 ring-1 ring-amber-500': item
                                                            .result_code === option.code && option.code === 'NA',
                                                    
                                                        'border-blue-500 bg-blue-50 text-blue-700 ring-1 ring-blue-500': item
                                                            .result_code === option.code && option.code === 'Ad',
                                                    
                                                        'border-violet-500 bg-violet-50 text-violet-700 ring-1 ring-violet-500': item
                                                            .result_code === option.code && option.code === 'T',
                                                    
                                                        'border-teal-500 bg-teal-50 text-teal-700 ring-1 ring-teal-500': item
                                                            .result_code === option.code && option.code === 'C',
                                                    
                                                        'border-gray-200 bg-white text-gray-600 hover:bg-gray-50': item
                                                            .result_code !== option.code
                                                    }"
                                                    :title="option.label">

                                                    <input type="radio" class="sr-only"
                                                        :name="`checklist_results[${item.inputIndex}][result_code]`"
                                                        :value="option.code" x-model="item.result_code"
                                                        @change="updateChecklistProgress()">

                                                    <span class="whitespace-nowrap" x-text="option.code"></span>

                                                </label>
                                            </template>

                                        </div>

                                    </div>

                                    {{-- Vehicle: Left / Right --}}
                                    <template x-if="assetType === 'vehicle'">

                                        <div class="lg:col-span-2">

                                            <p
                                                class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                                Side
                                            </p>

                                            <div class="flex flex-wrap gap-3">

                                                <label
                                                    class="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700">

                                                    <input type="checkbox"
                                                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                                        :name="`checklist_results[${item.inputIndex}][is_left]`"
                                                        value="1" x-model="item.is_left">

                                                    Left

                                                </label>

                                                <label
                                                    class="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700">

                                                    <input type="checkbox"
                                                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                                        :name="`checklist_results[${item.inputIndex}][is_right]`"
                                                        value="1" x-model="item.is_right">

                                                    Right

                                                </label>

                                            </div>

                                        </div>

                                    </template>

                                    {{-- Crane: Correct / Incorrect --}}
                                    <template x-if="assetType === 'crane'">

                                        <div class="lg:col-span-2">

                                            <p
                                                class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                                Response
                                            </p>

                                            <div class="flex flex-wrap gap-4">

                                                {{-- Correct --}}
                                                <label
                                                    class="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700">

                                                    <input type="checkbox"
                                                        class="rounded border-gray-300 text-green-600 focus:ring-green-500"
                                                        x-model="item.is_correct"
                                                        @change="
                                                            if (item.is_correct) {
                                                                item.is_incorrect = false;
                                                            }
                                                        ">

                                                    <span>Correct</span>

                                                </label>

                                                {{-- Incorrect --}}
                                                <label
                                                    class="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700">

                                                    <input type="checkbox"
                                                        class="rounded border-gray-300 text-red-600 focus:ring-red-500"
                                                        x-model="item.is_incorrect"
                                                        @change="
                                                            if (item.is_incorrect) {
                                                                item.is_correct = false;
                                                            }
                                                        ">

                                                    <span>Incorrect</span>

                                                </label>

                                            </div>

                                            {{-- Submit both boolean values --}}
                                            <input type="hidden"
                                                :name="`checklist_results[${item.inputIndex}][is_correct]`"
                                                :value="item.is_correct ? 1 : 0">

                                            <input type="hidden"
                                                :name="`checklist_results[${item.inputIndex}][is_incorrect]`"
                                                :value="item.is_incorrect ? 1 : 0">

                                        </div>

                                    </template>

                                    {{-- Note --}}
                                    <div class="lg:col-span-2">

                                        <label :for="`checklist-note-${item.inputIndex}`"
                                            class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Note
                                        </label>

                                        <input type="text" :id="`checklist-note-${item.inputIndex}`"
                                            :name="`checklist_results[${item.inputIndex}][note]`" x-model="item.note"
                                            maxlength="1000" placeholder="Optional note..."
                                            class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">

                                    </div>

                                </div>

                                {{-- Hidden values needed by backend --}}
                                <input type="hidden" :name="`checklist_results[${item.inputIndex}][defect_type_id]`"
                                    :value="item.defect_type_id">

                                <input type="hidden" :name="`checklist_results[${item.inputIndex}][title_snapshot]`"
                                    :value="item.title">

                            </article>
                        </template>

                    </div>

                </div>

            </section>
        </template>

    </div>

</div>
