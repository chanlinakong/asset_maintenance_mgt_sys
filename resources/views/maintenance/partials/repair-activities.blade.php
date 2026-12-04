{{-- REPAIR ACTIVITIES SECTION --}}
<div id="repair-activities-section-{{ $recordDefect->id }}" data-repair-activities="{{ $recordDefect->id }}"
    class="mt-4">

    {{-- HEADER --}}
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

        <div>
            <div class="flex items-center gap-2">
                <h4 class="text-sm font-bold text-gray-800">
                    Repair Activities
                </h4>

                <span
                    class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700">
                    {{ $visitRepairWorks->count() }}
                </span>
            </div>

            <p class="mt-1 text-xs text-gray-500">
                Recorded repair work for this defect during this visit.
            </p>
        </div>

        @if($canManageVisit)
            <button type="button" @click="$dispatch('open-repair-modal', {
                                                        mode: 'create',
                                                        defectId: {{ $recordDefect->id }}
                                                    })" title="Add repair activity" aria-label="Add repair activity" class="group inline-flex h-9 w-9 shrink-0 items-center justify-center
                                                           rounded-full border border-indigo-200 bg-indigo-50
                                                           text-indigo-600 transition-all duration-200
                                                           hover:border-indigo-300 hover:bg-indigo-100 hover:text-indigo-700
                                                           active:scale-95 focus:outline-none">

                <svg class="h-4.5 w-4.5 transition-transform duration-200 group-hover:rotate-90" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                </svg>
            </button>
        @endif

    </div>


    {{-- ACTIVITY LIST --}}
    <div class="space-y-3">

        @forelse($visitRepairWorks as $repairWork)

            <div x-data="{ expanded: false }"
                class="overflow-hidden rounded-xl border border-gray-200 bg-white transition hover:border-gray-300">

                {{-- ACTIVITY HEADER --}}
                <div class="flex items-start gap-3 p-4">

                    {{-- NUMBER --}}
                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-xs font-bold text-indigo-700">
                        #{{ $loop->iteration }}
                    </div>

                    {{-- DESCRIPTION AND REMARKS --}}
                    <button type="button" @click="expanded = !expanded" :aria-expanded="expanded.toString()"
                        class="min-w-0 flex-1 text-left">

                        <p class="text-xs font-semibold text-gray-400">
                            Repair Activity #{{ $loop->iteration }}
                        </p>

                        {{-- WORK PERFORMED --}}
                        <p class="mt-1.5 text-sm leading-5 text-gray-700">
                            <span class="font-semibold text-gray-500">Work performed:</span>
                            <span
                                class="font-medium text-gray-800 whitespace-pre-line">{{ $repairWork->work_description }}</span>
                        </p>

                        {{-- REMARKS --}}
                        @if(filled($repairWork->remarks))
                            <p class="mt-1 text-xs leading-5 text-gray-500">
                                <span class="font-semibold text-gray-500">Remarks:</span>
                                <span class="whitespace-pre-line">{{ $repairWork->remarks }}</span>
                            </p>
                        @endif

                    </button>

                    {{-- ACTIONS --}}
                    <div class="flex shrink-0 items-center gap-1.5">

                        @if($canManageVisit)

                                        {{-- EDIT --}}
                                        <button type="button"
                                            @click="$dispatch('open-repair-modal', {
                                                                                                                                                                                                                                                                                                            mode: 'edit',
                                                                                                                                                                                                                                                                                                            id: {{ $repairWork->id }},
                                                                                                                                                                                                                                                                                                            defectId: {{ $recordDefect->id }},
                                                                                                                                                                                                                                                                                                            description: @js($repairWork->work_description),
                                                                                                                                                                                                                                                                                                            remarks: @js($repairWork->remarks ?? ''),
                                                                                                                                                                                                                                                                                                            updateUrl: @js(route('maintenance.repair-works.update', [
                                                                                                                                                                                                                                                                                                                $maintenance,
                                                                                                                                                                                                                                                                                                                $visit,
                                                                                                                                                                                                                                                                                                                $recordDefect,
                                                                                                                                                                                                                                                                                                                $repairWork
                                                                                                                                                                                                                                                                                                            ]))
                                                                                                                                                                                                                                                                                                        })"
                                            title="Edit activity" aria-label="Edit activity"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg
                                                                                                                                                                                                                                                                                                               bg-gray-50 text-gray-500 transition
                                                                                                                                                                                                                                                                                                               hover:bg-indigo-50 hover:text-indigo-600">

                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                                stroke-linecap="round" stroke-linejoin="round">
                                                <path d="m15 5 4 4M4 20l4.5-1 11-11a2.1 2.1 0 0 0-3-3l-11 11L4 20Z" />
                                            </svg>
                                        </button>

                                        {{-- DELETE --}}
                                        <form method="POST" action="{{ route('maintenance.repair-works.destroy', [
                                $maintenance,
                                $visit,
                                $recordDefect,
                                $repairWork
                            ]) }}" class="js-repair-delete-form" data-defect-id="{{ $recordDefect->id }}"
                                            data-confirm="Are you sure you want to delete this repair activity?">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" title="Delete activity" aria-label="Delete activity"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg
                                                                                                                                                                                                                                                                                                                   bg-gray-50 text-gray-500 transition
                                                                                                                                                                                                                                                                                                                   hover:bg-red-50 hover:text-red-600">

                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M3 6h18" />
                                                    <path d="M8 6V4h8v2" />
                                                    <path d="M19 6l-1 14H6L5 6" />
                                                    <path d="M10 11v5" />
                                                    <path d="M14 11v5" />
                                                </svg>
                                            </button>
                                        </form>

                        @endif

                        <!-- <button type="button" @click="expanded = !expanded"
                                                                            class="rounded-md p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                                                                            :aria-label="expanded ? 'Collapse activity' : 'Expand activity'">

                                                                            <svg class="h-4 w-4 transition-transform duration-200" :class="expanded ? 'rotate-180' : ''"
                                                                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                                <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7" />
                                                                            </svg>

                                                                        </button> -->

                    </div>

                </div>


                {{-- EXPANDED CONTENT --}}
                <div x-cloak x-show="expanded" x-collapse class="border-t border-gray-100">


                    {{-- SPARE PARTS --}}
                    <div class="border-t border-gray-100 bg-gray-50/70 p-4" x-data="{
                                            showForm: false,
                                            open: false,
                                            search: '',
                                            selectedPartId: '',
                                            selectedName: '',
                                            quantity: '',
                                            unitCost: '',
                                            editingPartId: null,
                                            submitting: false,
                                            generalError: '',
                                            errors: {},

                                            parts: @js($parts->map(fn($part) => [
                                                'id' => $part->id,
                                                'name' => $part->name,
                                                'code' => $part->part_code,
                                                'default_unit_cost' => $part->default_unit_cost,
                                            ])->values()),

                                            partsUsed: @js($repairWork->maintenanceParts->map(fn($item) => [
                                                'id' => $item->id,
                                                'name' => $item->part_name ?? $item->part?->name ?? 'Unknown part',
                                                'code' => $item->part_code ?? $item->part?->part_code,
                                                'unit' => $item->unit ?? $item->part?->unit ?? '',
                                                'quantity' => (float) $item->quantity,
                                                'unit_cost' => (float) $item->unit_cost,
                                                'total_cost' => (float) $item->total_cost,
                                                'update_url' => route('maintenance.parts.update', [
                                                    $maintenance,
                                                    $visit,
                                                    $recordDefect,
                                                    $repairWork,
                                                    $item
                                                ]),
                                                'delete_url' => route('maintenance.parts.destroy', [
                                                    $maintenance,
                                                    $visit,
                                                    $recordDefect,
                                                    $repairWork,
                                                    $item
                                                ]),
                                            ])->values()),

                                            get filteredParts() {
                                                const term = this.search.toLowerCase().trim();

                                                if (!term) return this.parts;

                                                return this.parts.filter(part =>
                                                    part.name.toLowerCase().includes(term) ||
                                                    (part.code && part.code.toLowerCase().includes(term))
                                                );
                                            },

                                            selectPart(part) {
                                                this.selectedPartId = String(part.id);
                                                this.selectedName = part.name +
                                                    (part.code ? ' (' + part.code + ')' : '');

                                                this.unitCost = part.default_unit_cost ?? '0.00';
                                                this.search = '';
                                                this.open = false;
                                                this.errors = {};
                                            },

                                            resetForm() {
                                                this.selectedPartId = '';
                                                this.selectedName = '';
                                                this.quantity = '';
                                                this.unitCost = '';
                                                this.search = '';
                                                this.errors = {};
                                                this.generalError = '';
                                                this.open = false;
                                            },

                                            async submitPart(event) {
                                                if (this.submitting) return;

                                                this.submitting = true;
                                                this.errors = {};
                                                this.generalError = '';

                                                try {
                                                    const form = event.target;

                                                    const response = await fetch(form.action, {
                                                        method: 'POST',
                                                        headers: {
                                                            'Accept': 'application/json',
                                                            'X-Requested-With': 'XMLHttpRequest',
                                                        },
                                                        body: new FormData(form),
                                                    });

                                                    const result = await response.json();

                                                    if (!response.ok) {
                                                        if (response.status === 422 && result.errors) {
                                                            this.errors = result.errors;
                                                        } else {
                                                            this.generalError = result.message ||
                                                                'Unable to add this spare part. Please try again.';
                                                        }

                                                        return;
                                                    }

                                                    this.partsUsed.push(result.part);

                                                    this.resetForm();
                                                    this.showForm = false;

                                                } catch (error) {
                                                    this.generalError =
                                                        'A network error occurred. Please try again.';
                                                } finally {
                                                    this.submitting = false;
                                                }
                                            }
                                        }" @click.outside="open = false">

                        {{-- HEADER --}}
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-2">
                                <h5 class="text-xs font-bold text-gray-800">
                                    Spare Parts Used
                                </h5>

                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5
                                                           text-[10px] font-semibold text-gray-600"
                                    x-text="partsUsed.length + ' ' + (partsUsed.length === 1 ? 'part' : 'parts')">
                                </span>
                            </div>

                            @if($canManageVisit)
                                <button type="button" @click="showForm = !showForm"
                                    :aria-label="showForm ? 'Close spare part form' : 'Add spare part'"
                                    :title="showForm ? 'Close form' : 'Add spare part'"
                                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center
                                                                                               rounded-full border border-indigo-200 bg-indigo-50
                                                                                               text-indigo-600 transition-all duration-200
                                                                                               hover:border-indigo-300 hover:bg-indigo-100
                                                                                               hover:text-indigo-700 active:scale-95">

                                    <svg class="h-5 w-5 transition-transform duration-200" :class="showForm ? 'rotate-45' : ''"
                                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                                    </svg>
                                </button>
                            @endif
                        </div>

                        <p class="mt-1 text-xs text-gray-500">
                            Parts consumed for this repair activity.
                        </p>

                        {{-- PARTS TABLE --}}
                        <div x-cloak x-show="partsUsed.length > 0"
                            class="mt-3 max-h-64 overflow-auto rounded-lg border border-gray-200 bg-white">

                            <table class="min-w-full divide-y divide-gray-100 text-left">
                                <thead class="sticky top-0 z-10 bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2.5 text-xs font-semibold text-gray-800">
                                            Part
                                        </th>
                                        <th class="px-3 py-2.5 text-xs font-semibold text-gray-800">
                                            Quantity
                                        </th>
                                        <th class="px-3 py-2.5 text-xs font-semibold text-gray-800">
                                            Unit Cost
                                        </th>
                                        <th class="px-3 py-2.5 text-right text-xs font-semibold text-gray-800">
                                            Total
                                        </th>
                                        @if($canManageVisit)
                                            <th class="px-3 py-2.5 text-right text-xs font-semibold text-gray-800">
                                                Actions
                                            </th>
                                        @endif
                                    </tr>
                                </thead>

                                <template x-for="part in partsUsed" :key="part.id">
                                    <tbody class="divide-y divide-gray-100">

                                        <tr>
                                            <td class="px-3 py-3">
                                                <p class="text-xs font-semibold text-gray-800" x-text="part.name"></p>
                                                <p x-show="part.code" class="mt-0.5 text-xs text-gray-400"
                                                    x-text="part.code"></p>
                                            </td>

                                            <td class="whitespace-nowrap px-3 py-3 text-xs text-gray-600">
                                                <span x-text="Number(part.quantity).toFixed(2)"></span>
                                                <span x-text="part.unit"></span>
                                            </td>

                                            <td class="whitespace-nowrap px-3 py-3 text-xs text-gray-600"
                                                x-text="Number(part.unit_cost).toFixed(2)"></td>

                                            <td class="whitespace-nowrap px-3 py-3 text-right text-xs font-semibold text-gray-800"
                                                x-text="Number(part.total_cost).toFixed(2)"></td>

                                            @if($canManageVisit)
                                                                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                                                                    <div class="flex items-center justify-end gap-1">

                                                                                        {{-- Edit / Close --}}
                                                                                        <button type="button"
                                                                                            @click="editingPartId = editingPartId === part.id ? null : part.id"
                                                                                            :title="editingPartId === part.id ? 'Close edit' : 'Edit spare part'"
                                                                                            :aria-label="editingPartId === part.id ? 'Close edit' : 'Edit spare part'"
                                                                                            class="inline-flex h-8 w-8 items-center justify-center rounded-full
                                                   text-blue-600 transition-all duration-200
                                                   hover:bg-blue-50 hover:text-blue-700
                                                   focus:outline-none focus:ring-2 focus:ring-blue-500/20">

                                                                                            {{-- Modern Edit Icon --}}
                                                                                            <svg x-show="editingPartId !== part.id"
                                                                                                xmlns="http://www.w3.org/2000/svg" class="h-[17px] w-[17px]"
                                                                                                viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                                                                stroke-width="1.9" stroke-linecap="round"
                                                                                                stroke-linejoin="round">


                                                                                                <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z" />
                                                                                            </svg>

                                                                                            {{-- Close Icon --}}
                                                                                            <svg x-show="editingPartId === part.id" x-cloak
                                                                                                xmlns="http://www.w3.org/2000/svg" class="h-[17px] w-[17px]"
                                                                                                viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                                                                stroke-width="1.9" stroke-linecap="round"
                                                                                                stroke-linejoin="round">

                                                                                                <path d="M18 6 6 18" />
                                                                                                <path d="m6 6 12 12" />
                                                                                            </svg>
                                                                                        </button>

                                                                                        {{-- Remove --}}
                                                                                        <form method="POST" :action="part.delete_url"
                                                                                            onsubmit="return confirm('Remove this spare part?')">
                                                                                            @csrf
                                                                                            @method('DELETE')

                                                                                            <button type="submit" title="Remove spare part"
                                                                                                aria-label="Remove spare part"
                                                                                                class="inline-flex h-8 w-8 items-center justify-center rounded-full
                                                                                                                                       text-red-500 transition-colors duration-150
                                                                                                                                       hover:bg-red-50 hover:text-red-600
                                                                                                                                       focus:outline-none focus:ring-2 focus:ring-red-500/20">
                                                                                                <svg xmlns="http://www.w3.org/2000/svg"
                                                                                                    class="h-[17px] w-[17px]" viewBox="0 0 24 24" fill="none"
                                                                                                    stroke="currentColor" stroke-width="1.8"
                                                                                                    stroke-linecap="round" stroke-linejoin="round">
                                                                                                    <path d="M3 6h18" />
                                                                                                    <path d="M8 6V4h8v2" />
                                                                                                    <path d="M19 6l-1 14H6L5 6" />
                                                                                                    <path d="M10 11v5" />
                                                                                                    <path d="M14 11v5" />
                                                                                                </svg>
                                                                                            </button>
                                                                                        </form>

                                                                                    </div>
                                                                                </td>
                                            @endif
                                        </tr>

                                        @if($canManageVisit)
                                            <tr x-cloak x-show="editingPartId === part.id">
                                                <td colspan="5" class="bg-gray-50 p-3">
                                                    <form method="POST" :action="part.update_url"
                                                        class="grid grid-cols-1 gap-3 md:grid-cols-12">
                                                        @csrf
                                                        @method('PUT')

                                                        <div class="md:col-span-6">
                                                            <label class="mb-1 block text-xs font-semibold text-gray-700">
                                                                Spare Part
                                                            </label>
                                                            <p class="flex h-10 items-center rounded-lg border border-gray-200
                                                                                      bg-gray-100 px-3 text-xs text-gray-600"
                                                                x-text="part.name"></p>
                                                        </div>

                                                        <div class="md:col-span-3">
                                                            <label class="mb-1 block text-xs font-semibold text-gray-700">
                                                                Quantity
                                                            </label>
                                                            <input type="number" name="quantity" min="0.001" step="0.001"
                                                                required :value="part.quantity"
                                                                class="block h-10 w-full rounded-lg border border-gray-300
                                                                                       bg-white px-3 text-sm text-gray-900
                                                                                       focus:border-gray-500 focus:outline-none focus:ring-0">
                                                        </div>

                                                        <div class="md:col-span-3">
                                                            <label class="mb-1 block text-xs font-semibold text-gray-700">
                                                                Unit Cost
                                                            </label>
                                                            <input type="number" name="unit_cost" min="0" step="0.01" required
                                                                :value="part.unit_cost"
                                                                class="block h-10 w-full rounded-lg border border-gray-300
                                                                                       bg-white px-3 text-sm text-gray-900
                                                                                       focus:border-gray-500 focus:outline-none focus:ring-0">
                                                        </div>

                                                        <div class="flex justify-end gap-2 md:col-span-12">
                                                            <button type="button" @click="editingPartId = null"
                                                                class="rounded-lg border border-gray-200 bg-white px-3 py-2
                                                                                       text-xs font-semibold text-gray-600 hover:bg-gray-50">
                                                                Cancel
                                                            </button>

                                                            <button type="submit"
                                                                class="rounded-lg bg-indigo-600 px-3 py-2 text-xs
                                                                                       font-semibold text-white hover:bg-indigo-700">
                                                                Save Part
                                                            </button>
                                                        </div>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endif

                                    </tbody>
                                </template>
                            </table>
                        </div>

                        {{-- EMPTY STATE --}}
                        <div x-cloak x-show="partsUsed.length === 0" class="mt-3 rounded-lg border border-dashed border-gray-200
                                                   bg-white px-4 py-4 text-center">

                            <p class="text-xs text-gray-500">
                                No spare parts recorded for this repair activity.
                            </p>
                        </div>

                        {{-- ADD SPARE PART FORM --}}
                        @if($canManageVisit)
                                        <div x-cloak x-show="showForm" x-collapse
                                            class="mt-3 rounded-lg border border-gray-200 bg-white p-4">

                                            <form method="POST" action="{{ route('maintenance.parts.store', [
                                'maintenance' => $maintenance->id,
                                'visit' => $visit->id,
                                'recordDefect' => $recordDefect->id,
                                'repairWork' => $repairWork->id,
                            ]) }}" @submit.prevent="submitPart($event)" class="grid grid-cols-1 gap-3 md:grid-cols-12">

                                                @csrf

                                                {{-- SPARE PART --}}
                                                <div class="md:col-span-6">
                                                    <label class="mb-1.5 block text-xs font-semibold text-gray-700">
                                                        Select Spare Part
                                                    </label>

                                                    <input type="hidden" name="part_id" :value="selectedPartId">

                                                    <button type="button" @click="open = !open"
                                                        class="flex h-10 w-full items-center justify-between rounded-lg
                                                                                                                                                                                                   border border-gray-300 bg-white px-3 text-left text-sm
                                                                                                                                                                                                   transition focus:border-gray-500 focus:outline-none focus:ring-0">

                                                        <span class="truncate" :class="selectedName ? 'text-gray-900' : 'text-gray-400'"
                                                            x-text="selectedName || 'Choose a spare part'">
                                                        </span>

                                                        <svg class="h-4 w-4 shrink-0 text-gray-400 transition-transform"
                                                            :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                                                            stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                                        </svg>
                                                    </button>

                                                    {{-- DROPDOWN --}}
                                                    <div x-cloak x-show="open" x-transition
                                                        class="relative z-30 mt-1 overflow-hidden rounded-lg
                                                                                                                                                                                                   border border-gray-200 bg-white shadow-lg">

                                                        <div class="border-b border-gray-100 p-2">
                                                            <div class="relative">
                                                                <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                                                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <circle cx="11" cy="11" r="7" stroke-width="2" />
                                                                    <path d="m16 16 4 4" stroke-width="2" />
                                                                </svg>

                                                                <input type="text" x-model="search" @click.stop
                                                                    placeholder="Search by part name or code..."
                                                                    class="block h-10 w-full rounded-lg border border-gray-300
                                                                                                                                                                                                               bg-white py-2 pl-9 pr-3 text-sm text-gray-900
                                                                                                                                                                                                               placeholder:text-gray-400
                                                                                                                                                                                                               focus:border-gray-500 focus:outline-none focus:ring-0">
                                                            </div>
                                                        </div>

                                                        <div class="max-h-48 overflow-y-auto py-1">
                                                            <template x-for="part in filteredParts" :key="part.id">
                                                                <button type="button" @click="selectPart(part)"
                                                                    class="block w-full px-3 py-2.5 text-left text-sm transition hover:bg-indigo-50"
                                                                    :class="String(selectedPartId) === String(part.id) ? 'bg-indigo-50' : ''">

                                                                    <span class="block font-medium text-gray-800" x-text="part.name">
                                                                    </span>

                                                                    <span x-show="part.code" class="mt-0.5 block text-xs text-gray-500"
                                                                        x-text="part.code">
                                                                    </span>
                                                                </button>
                                                            </template>

                                                            <div x-show="filteredParts.length === 0"
                                                                class="px-3 py-5 text-center text-sm text-gray-500">
                                                                No spare parts found.
                                                            </div>
                                                        </div>

                                                        <div class="border-t border-gray-200 bg-gray-50 p-2">
                                                            <a href="{{ route('parts.create', [
                                'return_to' => request()->getRequestUri()
                            ]) }}" class="flex items-center gap-2 rounded-md px-3 py-2
                                                                                                                                                                                                           text-sm font-semibold text-indigo-600
                                                                                                                                                                                                           transition hover:bg-indigo-50 hover:text-indigo-700">

                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                                        d="M12 5v14m-7-7h14" />
                                                                </svg>

                                                                Create New Spare Part
                                                            </a>
                                                        </div>
                                                    </div>

                                                    <p x-show="errors.part_id" x-text="errors.part_id ? errors.part_id[0] : ''"
                                                        class="mt-1 text-xs text-red-600">
                                                    </p>
                                                </div>

                                                {{-- QUANTITY --}}
                                                <div class="md:col-span-3">
                                                    <label class="mb-1.5 block text-xs font-semibold text-gray-700">
                                                        Quantity
                                                    </label>

                                                    <input type="number" name="quantity" min="0.001" step="0.001" x-model="quantity"
                                                        required placeholder="Enter quantity"
                                                        class="block h-10 w-full rounded-lg border border-gray-300
                                                                                                                                                                                                   bg-white px-3 text-sm text-gray-900
                                                                                                                                                                                                   placeholder:text-gray-400
                                                                                                                                                                                                   focus:border-gray-500 focus:outline-none focus:ring-0">

                                                    <p x-show="errors.quantity" x-text="errors.quantity ? errors.quantity[0] : ''"
                                                        class="mt-1 text-xs text-red-600">
                                                    </p>
                                                </div>

                                                {{-- UNIT COST --}}
                                                <div class="md:col-span-3">
                                                    <label class="mb-1.5 block text-xs font-semibold text-gray-700">
                                                        Unit Cost
                                                    </label>

                                                    <input type="number" name="unit_cost" min="0" step="0.01" x-model="unitCost" required
                                                        placeholder="0.00"
                                                        class="block h-10 w-full rounded-lg border border-gray-300
                                                                                                                                                                                                   bg-white px-3 text-sm text-gray-900
                                                                                                                                                                                                   placeholder:text-gray-400
                                                                                                                                                                                                   focus:border-gray-500 focus:outline-none focus:ring-0">

                                                    <p x-show="errors.unit_cost" x-text="errors.unit_cost ? errors.unit_cost[0] : ''"
                                                        class="mt-1 text-xs text-red-600">
                                                    </p>
                                                </div>

                                                {{-- GENERAL ERROR --}}
                                                <div x-show="generalError" class="md:col-span-12">
                                                    <p x-text="generalError"
                                                        class="rounded-lg border border-red-200 bg-red-50 px-3 py-2
                                                                                                                                                                                                   text-xs text-red-700">
                                                    </p>
                                                </div>

                                                {{-- ACTIONS --}}
                                                <div class="flex justify-end gap-2 md:col-span-12">
                                                    <button type="button" @click="showForm = false; resetForm()" :disabled="submitting"
                                                        class="rounded-lg border border-gray-200 bg-white px-4 py-2
                                                                                                                                                                                                   text-xs font-semibold text-gray-600 hover:bg-gray-50
                                                                                                                                                                                                   disabled:opacity-50">
                                                        Cancel
                                                    </button>

                                                    <button type="submit"
                                                        :disabled="!selectedPartId || !quantity || unitCost === '' || submitting"
                                                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600
                                                                                                                                                                                                   px-4 py-2 text-xs font-semibold text-white transition
                                                                                                                                                                                                   hover:bg-indigo-700 disabled:cursor-not-allowed
                                                                                                                                                                                                   disabled:opacity-50">

                                                        <svg x-show="submitting" class="h-4 w-4 animate-spin" fill="none"
                                                            viewBox="0 0 24 24">
                                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                                                stroke-width="4" />
                                                            <path class="opacity-75" fill="currentColor"
                                                                d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                                                        </svg>

                                                        <span x-text="submitting ? 'Adding...' : 'Add Part'"></span>
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                        @endif
                    </div>


                    {{-- REPAIR ACTIVITY ATTACHMENTS --}}
                    <div class="p-4">

                        @include('maintenance.partials.defect-attachments', [
                            'maintenance' => $maintenance,
                            'visit' => $visit,
                            'recordDefect' => $recordDefect,
                            'repairWork' => $repairWork,
                        ])

                    </div>

                </div>

            </div>

        @empty

            <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50/50 px-4 py-8 text-center">

                <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-gray-100">
                    <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                    </svg>
                </div>

                <p class="mt-3 text-sm font-semibold text-gray-700">
                    No repair activities yet
                </p>

                <p class="mt-1 text-xs text-gray-500">
                    Add a repair activity to record the work performed.
                </p>

            </div>

        @endforelse

    </div>

</div>


{{-- REPAIR ACTIVITY MODAL --}}
<div x-data="repairActivityModal({
        storeUrl: @js(route('maintenance.repair-works.store', [
            $maintenance,
            $visit,
            $recordDefect
        ])),
        defectId: {{ $recordDefect->id }}
    })" @open-repair-modal.window="
        if (Number($event.detail.defectId) === Number(defectId)) {
            openModal($event.detail)
        }
    " @keydown.escape.window="closeModal()" x-cloak>
    {{-- LIGHT BACKDROP --}}
    <div x-show="show" x-transition.opacity
        class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-gray-900/30 p-3 sm:p-4"
        @click.self="closeModal()">
        {{-- MODAL --}}
        <div x-show="show" x-transition
            class="my-auto w-full max-w-md overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl"
            @click.stop>
            {{-- HEADER --}}
            <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3.5">
                <div>
                    <h3 class="text-sm font-bold text-gray-800"
                        x-text="mode === 'edit' ? 'Edit Repair Activity' : 'Add Repair Activity'"></h3>

                    <p class="mt-0.5 text-xs text-gray-500">
                        Enter the repair work details.
                    </p>
                </div>

                <button type="button" @click="closeModal()"
                    class="rounded-md p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                    aria-label="Close modal">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- FORM --}}
            <form method="POST" :action="mode === 'edit' ? updateUrl : storeUrl" @submit.prevent="submitModal($event)">
                @csrf

                <input type="hidden" name="_method" value="PUT" :disabled="mode !== 'edit'">

                <div class="space-y-3.5 px-4 py-4">

                    {{-- WORK DESCRIPTION --}}
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-gray-700">
                            Work Description
                            <span class="text-red-500">*</span>
                        </label>

                        <textarea name="work_description" x-model="description" rows="3" maxlength="10000" required
                            placeholder="Describe the repair work performed..." class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900
           placeholder:text-gray-400 focus:border-gray-500 focus:outline-none focus:ring-0"></textarea>

                        <template x-if="errors.work_description">
                            <p class="mt-1 text-xs text-red-600" x-text="errors.work_description[0]"></p>
                        </template>
                    </div>

                    {{-- REMARKS --}}
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-gray-700">
                            Remarks
                            <span class="font-normal text-gray-400">(Optional)</span>
                        </label>

                        <textarea name="remarks" x-model="remarks" rows="2" maxlength="5000"
                            placeholder="Additional notes..." class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900
           placeholder:text-gray-400 focus:border-gray-500 focus:outline-none focus:ring-0"></textarea>

                        <template x-if="errors.remarks">
                            <p class="mt-1 text-xs text-red-600" x-text="errors.remarks[0]"></p>
                        </template>
                    </div>

                    {{-- GENERAL ERROR --}}
                    <template x-if="generalError">
                        <div class="rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-xs text-red-600"
                            x-text="generalError"></div>
                    </template>
                </div>

                {{-- FOOTER --}}
                <div class="flex justify-end gap-2 border-t border-gray-100 bg-gray-50/50 px-4 py-3">
                    <button type="button" @click="closeModal()" :disabled="saving"
                        class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:opacity-50">
                        Cancel
                    </button>

                    <button type="submit" :disabled="saving"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                        <svg x-show="saving" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z" />
                        </svg>

                        <span x-text="saving
                                ? 'Saving...'
                                : (mode === 'edit' ? 'Save Changes' : 'Add Activity')"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>