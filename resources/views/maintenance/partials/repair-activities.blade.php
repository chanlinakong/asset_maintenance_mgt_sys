@php
    $isDefectResolved = $recordDefect->repair_outcome === 'resolved';
    $canManageRepairActivity = $canManageVisit && !$isDefectResolved;
@endphp

<div id="repair-activities-section-{{ $visit->id }}-{{ $recordDefect->id }}"
    data-repair-activities="{{ $visit->id }}-{{ $recordDefect->id }}" data-visit-id="{{ $visit->id }}"
    data-defect-id="{{ $recordDefect->id }}" class="mt-4">
    {{-- HEADER --}}
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <h4 class="text-sm font-bold text-gray-800">Repair Activities</h4>

                <span
                    class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700">
                    {{ $visitRepairWorks->count() }}
                </span>
            </div>

            <p class="mt-1 text-xs text-gray-500">
                Recorded repair work for this defect during this visit.
            </p>
        </div>

        <button type="button" x-show="canManageRepairActivity" x-cloak
            @click="
                if (canManageRepairActivity) {
                    $dispatch('open-repair-modal', {
                        mode: 'create',
                        visitId: {{ $visit->id }},
                        defectId: {{ $recordDefect->id }}
                    });
                }
            "
            title="Add repair activity" aria-label="Add repair activity"
            class="group inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-indigo-200 bg-indigo-50 text-indigo-600 transition hover:border-indigo-300 hover:bg-indigo-100 hover:text-indigo-700 active:scale-95">
            <svg class="h-4.5 w-4.5 transition-transform duration-200 group-hover:rotate-90" fill="none"
                viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
            </svg>
        </button>
    </div>

    {{-- ACTIVITY LIST --}}
    <div class="space-y-3">
        @forelse($visitRepairWorks as $repairWork)
            <div x-data="{ expanded: false }"
                class="overflow-hidden rounded-xl border border-gray-200 bg-white transition hover:border-gray-300">
                {{-- ACTIVITY HEADER --}}
                <div class="flex items-start gap-3 p-4">
                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-xs font-bold text-indigo-700">
                        #{{ $loop->iteration }}
                    </div>

                    <button type="button" @click="expanded = !expanded" :aria-expanded="expanded.toString()"
                        class="min-w-0 flex-1 text-left">
                        <p class="text-xs font-semibold text-gray-400">
                            Repair Activity #{{ $loop->iteration }}
                        </p>

                        <p class="mt-1.5 text-sm leading-5 text-gray-700">
                            <span class="font-semibold text-gray-500">Work performed:</span>
                            <span
                                class="whitespace-pre-line font-medium text-gray-800">{{ $repairWork->work_description }}</span>
                        </p>

                        @if (filled($repairWork->remarks))
                            <p class="mt-1 text-xs leading-5 text-gray-500">
                                <span class="font-semibold">Remarks:</span>
                                <span class="whitespace-pre-line">{{ $repairWork->remarks }}</span>
                            </p>
                        @endif
                    </button>

                    {{-- ACTIONS --}}
                    <div x-show="canManageRepairActivity" x-cloak class="flex shrink-0 items-center gap-1.5">
                        <button type="button"
                            @click="
                                if (canManageRepairActivity) {
                                    $dispatch('open-repair-modal', {
                                        mode: 'edit',
                                        visitId: {{ $visit->id }},
                                        defectId: {{ $recordDefect->id }},
                                        id: {{ $repairWork->id }},
                                        description: @js($repairWork->work_description),
                                        remarks: @js($repairWork->remarks ?? ''),
                                        updateUrl: @js(route('maintenance.repair-works.update', [$maintenance, $visit, $recordDefect, $repairWork]))
                                    });
                                }
                            "
                            title="Edit activity" aria-label="Edit activity"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-gray-50 text-gray-500 transition hover:bg-indigo-50 hover:text-indigo-600">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m15 5 4 4M4 20l4.5-1 11-11a2.1 2.1 0 0 0-3-3l-11 11L4 20Z" />
                            </svg>
                        </button>

                        <form method="POST"
                            action="{{ route('maintenance.repair-works.destroy', [$maintenance, $visit, $recordDefect, $repairWork]) }}"
                            class="js-repair-delete-form" data-visit-id="{{ $visit->id }}"
                            data-defect-id="{{ $recordDefect->id }}">
                            @csrf
                            @method('DELETE')

                            <button type="submit" title="Delete activity" aria-label="Delete activity"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-gray-50 text-gray-500 transition hover:bg-red-50 hover:text-red-600">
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
                    </div>
                </div>

                {{-- EXPANDED CONTENT --}}
                <div x-cloak x-show="expanded" x-collapse class="border-t border-gray-100">
                    {{-- SPARE PARTS --}}
                    <div class="border-t border-gray-100 bg-gray-50/70 p-4" x-data="{
                        canManageRepairActivity: @js((bool) $canManageRepairActivity),
                    
                        showForm: false,
                        open: false,
                        search: '',
                    
                        selectedPartId: '',
                        selectedName: '',
                        selectedSalePrice: 0,
                    
                        quantity: '',
                        editingPartId: null,
                    
                        source: 'company',
                        customerPartName: '',
                        customerPartCode: '',
                    
                        warehouses: @js(
    $warehouses
        ->map(
            fn($warehouse) => [
                'id' => $warehouse->id,
                'name' => $warehouse->name,
            ],
        )
        ->values(),
),
                    
                        submitting: false,
                        generalError: '',
                        errors: {},
                    
                        selectedWarehouseId: '',
                        availability: {},
                        availabilityLoading: false,
                        availabilityError: '',
                    
                        availabilityUrl: @js(route('maintenance.parts.availability', [$maintenance, $visit, $recordDefect, $repairWork])),
                    
                        parts: @js(
    $parts
        ->map(
            fn($part) => [
                'id' => $part->id,
                'name' => $part->name,
                'part_code' => $part->part_code,
                'unit' => $part->partUnit?->abbreviation ?? $part->partUnit?->name,
                'default_sale_price' => (float) $part->default_sale_price,
            ],
        )
        ->values(),
),
                    
                        partsUsed: @js(
    $repairWork->maintenanceParts
        ->map(
            fn($part) => [
                'id' => $part->id,
                'part_id' => $part->part_id,
                'part_name' => $part->part_name,
                'part_code' => $part->part_code,
                'unit' => $part->unit,
                'quantity' => (float) $part->quantity,
                'source' => $part->source ?? 'company',
                'warehouse_id' => $part->warehouse_id,
                'warehouse_name' => $part->warehouse?->name,
                'sale_unit_price' => $part->sale_unit_price !== null ? (float) $part->sale_unit_price : null,
                'sale_total' => $part->sale_total !== null ? (float) $part->sale_total : null,
                'unit_cost' => $part->unit_cost !== null ? (float) $part->unit_cost : null,
                'total_cost' => $part->total_cost !== null ? (float) $part->total_cost : null,
                'is_issued' => $part->inventory_transaction_item_id !== null,
                'update_url' => route('maintenance.parts.update', [$maintenance, $visit, $recordDefect, $repairWork, $part]),
                'delete_url' => route('maintenance.parts.destroy', [$maintenance, $visit, $recordDefect, $repairWork, $part]),
            ],
        )
        ->values(),
),
                    
                        get filteredParts() {
                            const term = this.search.toLowerCase().trim();
                    
                            if (!term) {
                                return this.parts;
                            }
                    
                            return this.parts.filter(part =>
                                part.name.toLowerCase().includes(term) ||
                                (part.part_code || '')
                                .toLowerCase().includes(term)
                            );
                        },
                    
                        // Only company-owned parts can be issued from inventory.
                        get unissuedParts() {
                            return this.partsUsed.filter(part =>
                                part.source === 'company' &&
                                part.part_id !== null &&
                                part.warehouse_id !== null &&
                                !part.is_issued
                            );
                        },
                    
                        selectPart(part) {
                            if (!this.canManageRepairActivity) return;
                    
                            this.selectedPartId = part.id;
                            this.selectedName = part.name;
                            this.selectedSalePrice = Number(part.default_sale_price || 0);
                    
                            this.search = '';
                            this.open = false;
                            this.errors = {};
                        },
                    
                        resetForm() {
                            this.source = 'company';
                    
                            this.selectedPartId = '';
                            this.selectedName = '';
                            this.selectedSalePrice = 0;
                    
                            this.customerPartName = '';
                            this.customerPartCode = '';
                    
                            this.quantity = '';
                            this.selectedWarehouseId = '';
                    
                            this.search = '';
                            this.errors = {};
                            this.generalError = '';
                            this.open = false;
                    
                            this.availability = {};
                            this.availabilityError = '';
                        },
                    
                        changeSource(source) {
                            if (!['company', 'customer'].includes(source)) return;
                    
                            this.source = source;
                    
                            this.selectedPartId = '';
                            this.selectedName = '';
                            this.selectedSalePrice = 0;
                    
                            this.customerPartName = '';
                            this.customerPartCode = '';
                    
                            this.selectedWarehouseId = '';
                            this.availability = {};
                            this.availabilityError = '';
                    
                            this.errors = {};
                            this.generalError = '';
                        },
                    
                        async loadAvailability() {
                            this.availability = {};
                            this.availabilityError = '';
                    
                            if (!this.selectedWarehouseId) return;
                    
                            this.availabilityLoading = true;
                    
                            try {
                                const url = new URL(
                                    this.availabilityUrl,
                                    window.location.origin
                                );
                    
                                url.searchParams.set(
                                    'warehouse_id',
                                    this.selectedWarehouseId
                                );
                    
                                const response = await fetch(url, {
                                    headers: {
                                        'Accept': 'application/json',
                                        'X-Requested-With': 'XMLHttpRequest',
                                    },
                                });
                    
                                const result = await response.json();
                    
                                if (!response.ok) {
                                    throw new Error(
                                        result.message || 'Unable to load stock availability.'
                                    );
                                }
                    
                                this.availability = result.availability || {};
                    
                            } catch (error) {
                                this.availabilityError =
                                    error.message || 'Unable to load stock availability.';
                    
                                this.availability = {};
                            } finally {
                                this.availabilityLoading = false;
                            }
                        },
                    
                        async submitPart(event) {
                            if (!this.canManageRepairActivity || this.submitting) {
                                return;
                            }
                    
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
                                            'Unable to add this spare part.';
                                    }
                    
                                    return;
                                }
                    
                                if (!result.part) {
                                    throw new Error('The server returned an invalid response.');
                                }
                    
                                this.partsUsed.push(result.part);
                    
                                window.dispatchEvent(
                                    new CustomEvent('maintenance-part-cost-changed', {
                                        detail: {
                                            delta: Number(result.part.total_cost || 0),
                                        },
                                    })
                                );
                    
                                // Preserve the selected warehouse before resetting.
                                const warehouseId = this.selectedWarehouseId;
                    
                                this.resetForm();
                                this.showForm = false;
                    
                                if (warehouseId) {
                                    this.selectedWarehouseId = warehouseId;
                                    await this.loadAvailability();
                                }
                            } catch (error) {
                                this.generalError =
                                    error.message || 'A network error occurred. Please try again.';
                            } finally {
                                this.submitting = false;
                            }
                        },
                    
                        async updatePart(event, part) {
                            if (
                                !this.canManageRepairActivity ||
                                this.submitting ||
                                part.is_issued
                            ) {
                                return;
                            }
                    
                            const form = event.target;
                            const oldTotal = Number(part.total_cost || 0);
                    
                            this.submitting = true;
                            this.errors = {};
                            this.generalError = '';
                    
                            try {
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
                                    this.generalError =
                                        result.message || 'Unable to update this spare part.';
                    
                                    this.errors = result.errors || {};
                                    return;
                                }
                    
                                if (!result.part) {
                                    throw new Error('The server returned an invalid response.');
                                }
                    
                                const updatedPart = result.part;
                                const newTotal = Number(updatedPart.total_cost || 0);
                    
                                const index = this.partsUsed.findIndex(
                                    item => item.id === part.id
                                );
                    
                                if (index !== -1) {
                                    this.partsUsed[index] = {
                                        ...part,
                                        ...updatedPart,
                                        update_url: part.update_url,
                                        delete_url: part.delete_url,
                                    };
                                }
                    
                                window.dispatchEvent(
                                    new CustomEvent('maintenance-part-cost-changed', {
                                        detail: {
                                            delta: newTotal - oldTotal,
                                        },
                                    })
                                );
                    
                                this.editingPartId = null;
                            } catch (error) {
                                this.generalError =
                                    error.message || 'A network error occurred. Please try again.';
                            } finally {
                                this.submitting = false;
                            }
                        },
                    
                        async deletePart(event, part) {
                            if (
                                !this.canManageRepairActivity ||
                                this.submitting ||
                                part.is_issued
                            ) {
                                return;
                            }
                    
                            if (!confirm('Remove this spare part?')) return;
                    
                            const form = event.target;
                            const oldTotal = Number(part.total_cost || 0);
                    
                            this.submitting = true;
                            this.generalError = '';
                    
                            try {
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
                                    this.generalError =
                                        result.message || 'Unable to remove this spare part.';
                    
                                    return;
                                }
                    
                                this.partsUsed = this.partsUsed.filter(
                                    item => item.id !== part.id
                                );
                    
                                window.dispatchEvent(
                                    new CustomEvent('maintenance-part-cost-changed', {
                                        detail: {
                                            delta: -oldTotal,
                                        },
                                    })
                                );
                    
                                if (this.editingPartId === part.id) {
                                    this.editingPartId = null;
                                }
                    
                                if (this.selectedWarehouseId) {
                                    await this.loadAvailability();
                                }
                            } catch (error) {
                                this.generalError =
                                    error.message || 'A network error occurred. Please try again.';
                            } finally {
                                this.submitting = false;
                            }
                        },
                    }"
                        x-effect="
                            if (!canManageRepairActivity) {
                                showForm = false;
                                open = false;
                                editingPartId = null;
                            }
                        "
                        @click.outside="open = false">
                        {{-- SPARE PARTS HEADER --}}
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-2">
                                <h5 class="text-xs font-bold text-gray-800">
                                    Spare Parts Used
                                </h5>

                                <span
                                    class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-600"
                                    x-text="partsUsed.length + ' ' + (partsUsed.length === 1 ? 'part' : 'parts')"></span>
                            </div>

                            <button type="button" x-show="canManageRepairActivity" x-cloak
                                @click="
                                    if (canManageRepairActivity) {
                                        resetForm();
                                        showForm = true;
                                    }
                                "
                                :aria-label="showForm ? 'Close spare part form' : 'Add spare part'"
                                :title="showForm ? 'Close form' : 'Add spare part'"
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-indigo-200 bg-indigo-50 text-indigo-600 transition hover:border-indigo-300 hover:bg-indigo-100 hover:text-indigo-700 active:scale-95">
                                <svg class="h-5 w-5 transition-transform duration-200"
                                    :class="showForm ? 'rotate-45' : ''" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                                </svg>
                            </button>
                        </div>

                        <p class="mt-1 text-xs text-gray-500">
                            Parts recorded for this repair activity. Company inventory is deducted only after issue
                            confirmation.
                        </p>

                        {{-- GENERAL ERROR --}}
                        <div x-cloak x-show="generalError"
                            class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
                            x-text="generalError"></div>

                        {{-- PARTS TABLE --}}
                        <div x-cloak x-show="partsUsed.length > 0"
                            class="mt-3 overflow-x-auto rounded-lg border border-gray-200 bg-white">
                            <table class="min-w-full divide-y divide-gray-100 text-left">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2.5 text-xs font-semibold text-gray-700">
                                            Part
                                        </th>

                                        <th class="px-3 py-2.5 text-xs font-semibold text-gray-700">
                                            Quantity
                                        </th>

                                        <th class="px-3 py-2.5 text-xs font-semibold text-gray-700">
                                            Status
                                        </th>

                                        <th x-show="canManageRepairActivity" x-cloak
                                            class="px-3 py-2.5 text-right text-xs font-semibold text-gray-700">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-gray-100">
                                    <template x-for="part in partsUsed" :key="part.id">
                                        <tr>
                                            {{-- PART --}}
                                            <td class="px-3 py-3">
                                                <p class="text-xs font-semibold text-gray-800"
                                                    x-text="part.part_name"></p>

                                                <p x-show="part.part_code" class="mt-0.5 text-xs text-gray-400"
                                                    x-text="part.part_code"></p>

                                                <span x-show="part.source === 'company'"
                                                    class="mt-1 inline-flex rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">
                                                    Company-owned
                                                </span>

                                                <span x-show="part.source === 'customer'"
                                                    class="mt-1 inline-flex rounded-full bg-purple-50 px-2 py-0.5 text-[10px] font-semibold text-purple-700">
                                                    Customer-supplied
                                                </span>

                                                <p x-show="part.source === 'company' && part.warehouse_name"
                                                    class="mt-1 text-[10px] text-gray-400"
                                                    x-text="'Warehouse: ' + part.warehouse_name"></p>
                                            </td>

                                            {{-- QUANTITY --}}
                                            <td class="whitespace-nowrap px-3 py-3 text-xs text-gray-600">
                                                <span x-text="Number(part.quantity).toFixed(3)"></span>
                                                <span x-text="part.unit || ''"></span>
                                            </td>

                                            {{-- STATUS --}}
                                            <td class="whitespace-nowrap px-3 py-3">
                                                <span x-show="part.source === 'customer'"
                                                    class="inline-flex rounded-full bg-purple-50 px-2 py-1 text-[10px] font-semibold text-purple-700">
                                                    Customer-supplied
                                                </span>

                                                <span x-show="part.source === 'company' && !part.is_issued"
                                                    class="inline-flex rounded-full bg-amber-50 px-2 py-1 text-[10px] font-semibold text-amber-700">
                                                    Not issued
                                                </span>

                                                <span x-show="part.source === 'company' && part.is_issued"
                                                    class="inline-flex rounded-full bg-green-50 px-2 py-1 text-[10px] font-semibold text-green-700">
                                                    Issued
                                                </span>
                                            </td>

                                            {{-- ACTIONS --}}
                                            <td x-show="canManageRepairActivity" x-cloak
                                                class="whitespace-nowrap px-3 py-3 text-right">
                                                <div x-show="!part.is_issued"
                                                    class="flex items-center justify-end gap-1">
                                                    {{-- EDIT --}}
                                                    <button type="button"
                                                        @click="editingPartId = editingPartId === part.id ? null : part.id"
                                                        :title="editingPartId === part.id ? 'Close edit' : 'Edit quantity'"
                                                        class="inline-flex h-8 w-8 items-center justify-center rounded-full text-blue-600 transition hover:bg-blue-50 hover:text-blue-700">
                                                        <svg x-show="editingPartId !== part.id"
                                                            class="h-[17px] w-[17px]" viewBox="0 0 24 24"
                                                            fill="none" stroke="currentColor" stroke-width="1.9"
                                                            stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z" />
                                                        </svg>

                                                        <svg x-show="editingPartId === part.id" x-cloak
                                                            class="h-[17px] w-[17px]" viewBox="0 0 24 24"
                                                            fill="none" stroke="currentColor" stroke-width="1.9"
                                                            stroke-linecap="round">
                                                            <path d="M18 6 6 18" />
                                                            <path d="m6 6 12 12" />
                                                        </svg>
                                                    </button>

                                                    {{-- DELETE --}}
                                                    <form method="POST" :action="part.delete_url"
                                                        @submit.prevent="deletePart($event, part)">
                                                        @csrf
                                                        @method('DELETE')

                                                        <button type="submit" title="Remove spare part"
                                                            class="inline-flex h-8 w-8 items-center justify-center rounded-full text-red-500 transition hover:bg-red-50 hover:text-red-600">
                                                            <svg class="h-[17px] w-[17px]" viewBox="0 0 24 24"
                                                                fill="none" stroke="currentColor"
                                                                stroke-width="1.8" stroke-linecap="round"
                                                                stroke-linejoin="round">
                                                                <path d="M3 6h18" />
                                                                <path d="M8 6V4h8v2" />
                                                                <path d="M19 6l-1 14H6L5 6" />
                                                                <path d="M10 11v5" />
                                                                <path d="M14 11v5" />
                                                            </svg>
                                                        </button>
                                                    </form>
                                                </div>

                                                <span x-show="part.is_issued" class="text-[10px] text-gray-400">
                                                    Locked
                                                </span>
                                            </td>
                                        </tr>
                                    </template>

                                    {{-- EDIT QUANTITY ROWS --}}
                                    <template x-for="part in partsUsed" :key="'edit-' + part.id">
                                        <tr x-cloak
                                            x-show="canManageRepairActivity && !part.is_issued && editingPartId === part.id">
                                            <td :colspan="canManageRepairActivity ? 4 : 3" class="bg-gray-50 p-3">
                                                <form method="POST" :action="part.update_url"
                                                    @submit.prevent="updatePart($event, part)"
                                                    class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                                                    @csrf
                                                    @method('PUT')

                                                    <div class="sm:col-span-5">
                                                        <label class="mb-1 block text-xs font-semibold text-gray-700">
                                                            Spare Part
                                                        </label>

                                                        <p class="flex h-10 items-center rounded-lg border border-gray-200 bg-gray-100 px-3 text-xs text-gray-600"
                                                            x-text="part.part_name"></p>
                                                    </div>

                                                    <div class="sm:col-span-3">
                                                        <label class="mb-1 block text-xs font-semibold text-gray-700">
                                                            Quantity
                                                        </label>

                                                        <input type="number" name="quantity" min="0.001"
                                                            step="0.001" required :value="part.quantity"
                                                            class="block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-indigo-500 focus:ring-indigo-500">

                                                        <p x-show="errors.quantity"
                                                            x-text="errors.quantity ? errors.quantity[0] : ''"
                                                            class="mt-1 text-xs text-red-600"></p>
                                                    </div>

                                                    <div class="flex items-end justify-end gap-2 sm:col-span-4">
                                                        <button type="button" @click="editingPartId = null"
                                                            class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">
                                                            Cancel
                                                        </button>

                                                        <button type="submit" :disabled="submitting"
                                                            class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                                                            Save Quantity
                                                        </button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        {{-- EMPTY STATE --}}
                        <div x-cloak x-show="partsUsed.length === 0"
                            class="mt-3 rounded-lg border border-dashed border-gray-200 bg-white px-4 py-4 text-center">
                            <p class="text-xs text-gray-500">
                                No spare parts recorded for this repair activity.
                            </p>
                        </div>

                        {{-- ADD SPARE PART MODAL --}}
                        <div x-cloak x-show="canManageRepairActivity && showForm" x-transition.opacity
                            class="fixed inset-0 z-[110] flex items-center justify-center overflow-y-auto bg-gray-900/40 p-3 sm:p-4"
                            @click.self="showForm = false; resetForm()">
                            <div x-show="canManageRepairActivity && showForm" x-transition @click.stop
                                class="my-auto w-full max-w-lg overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl">
                                {{-- MODAL HEADER --}}
                                <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3.5">
                                    <div>
                                        <h3 class="text-sm font-bold text-gray-800">
                                            Add Spare Part
                                        </h3>

                                        <p class="mt-0.5 text-xs text-gray-500">
                                            Record a part used for this repair activity.
                                        </p>
                                    </div>

                                    <button type="button" @click="showForm = false; resetForm()"
                                        class="rounded-md p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                                        aria-label="Close modal">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                            stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>

                                {{-- FORM --}}
                                <form method="POST"
                                    action="{{ route('maintenance.parts.store', [
                                        'maintenance' => $maintenance->id,
                                        'visit' => $visit->id,
                                        'recordDefect' => $recordDefect->id,
                                        'repairWork' => $repairWork->id,
                                    ]) }}"
                                    @submit.prevent="submitPart($event)">
                                    @csrf

                                    <div class="space-y-4 px-4 py-4">
                                        {{-- SOURCE --}}
                                        <div>
                                            <label class="mb-2 block text-xs font-semibold text-gray-700">
                                                Part Source
                                            </label>

                                            <div class="grid grid-cols-2 gap-2">
                                                <button type="button" @click="changeSource('company')"
                                                    :class="source === 'company'
                                                        ?
                                                        'border-indigo-300 bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200' :
                                                        'border-gray-200 bg-white text-gray-600 hover:bg-gray-50'"
                                                    class="rounded-lg border px-3 py-3 text-left transition">
                                                    <span class="block text-xs font-semibold">
                                                        Company-owned
                                                    </span>
                                                    <span class="mt-1 block text-[10px] text-gray-500">
                                                        From company inventory
                                                    </span>
                                                </button>

                                                <button type="button" @click="changeSource('customer')"
                                                    :class="source === 'customer'
                                                        ?
                                                        'border-purple-300 bg-purple-50 text-purple-700 ring-1 ring-purple-200' :
                                                        'border-gray-200 bg-white text-gray-600 hover:bg-gray-50'"
                                                    class="rounded-lg border px-3 py-3 text-left transition">
                                                    <span class="block text-xs font-semibold">
                                                        Customer-supplied
                                                    </span>
                                                    <span class="mt-1 block text-[10px] text-gray-500">
                                                        Provided by the customer
                                                    </span>
                                                </button>
                                            </div>

                                            <input type="hidden" name="source" :value="source">

                                            <p x-show="errors.source" x-text="errors.source ? errors.source[0] : ''"
                                                class="mt-1 text-xs text-red-600"></p>
                                        </div>

                                        {{-- COMPANY-OWNED PART --}}
                                        <div x-show="source === 'company'" x-cloak class="space-y-3">
                                            {{-- CATALOGUE PART --}}
                                            <div>
                                                <label class="mb-1.5 block text-xs font-semibold text-gray-700">
                                                    Select Spare Part
                                                    <span class="text-red-500">*</span>
                                                </label>

                                                <input type="hidden" name="part_id" :value="selectedPartId"
                                                    :disabled="source !== 'company'">

                                                <button type="button"
                                                    @click="if (canManageRepairActivity) open = !open"
                                                    class="flex h-10 w-full items-center justify-between rounded-lg border border-gray-300 bg-white px-3 text-left text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                                                    <span class="truncate"
                                                        :class="selectedName ? 'text-gray-900' : 'text-gray-400'"
                                                        x-text="selectedName || 'Choose a spare part'"></span>

                                                    <svg class="h-4 w-4 shrink-0 text-gray-400"
                                                        :class="open ? 'rotate-180' : ''" fill="none"
                                                        stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="m6 9 6 6 6-6" />
                                                    </svg>
                                                </button>

                                                {{-- PART DROPDOWN --}}
                                                <div x-cloak x-show="open && source === 'company'" x-transition
                                                    class="relative z-30 mt-1 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg">
                                                    <div class="border-b border-gray-100 p-2">
                                                        <input type="text" x-model="search" @click.stop
                                                            placeholder="Search by part name or code..."
                                                            class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                                                    </div>

                                                    <div class="max-h-48 overflow-y-auto py-1">
                                                        <template x-for="part in filteredParts"
                                                            :key="part.id">
                                                            <button type="button" @click="selectPart(part)"
                                                                class="block w-full px-3 py-2.5 text-left text-sm hover:bg-indigo-50"
                                                                :class="String(selectedPartId) === String(part.id) ?
                                                                    'bg-indigo-50' : ''">
                                                                <span class="block font-medium text-gray-800"
                                                                    x-text="part.name"></span>

                                                                <span x-show="part.part_code"
                                                                    class="mt-0.5 block text-xs text-gray-500"
                                                                    x-text="part.part_code"></span>
                                                            </button>
                                                        </template>

                                                        <div x-show="filteredParts.length === 0"
                                                            class="px-3 py-5 text-center text-sm text-gray-500">
                                                            No spare parts found.
                                                        </div>
                                                    </div>

                                                    @if (auth()->user()->role->value === 'admin')
                                                        <div class="border-t border-gray-200 bg-gray-50 p-2">
                                                            <a href="{{ route('parts.create', [
                                                                'return_to' => request()->getRequestUri(),
                                                            ]) }}"
                                                                class="flex items-center gap-2 rounded-md px-3 py-2 text-sm font-semibold text-indigo-600 hover:bg-indigo-50">
                                                                <svg class="h-4 w-4" fill="none"
                                                                    stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round"
                                                                        stroke-linejoin="round" stroke-width="2"
                                                                        d="M12 5v14m-7-7h14" />
                                                                </svg>
                                                                Create New Spare Part
                                                            </a>
                                                        </div>
                                                    @endif
                                                </div>

                                                <p x-show="errors.part_id"
                                                    x-text="errors.part_id ? errors.part_id[0] : ''"
                                                    class="mt-1 text-xs text-red-600"></p>
                                            </div>

                                            {{-- SOURCE WAREHOUSE --}}
                                            <div>
                                                <label class="mb-1.5 block text-xs font-semibold text-gray-700">
                                                    Source Warehouse
                                                    <span class="text-red-500">*</span>
                                                </label>

                                                <select name="warehouse_id" x-model="selectedWarehouseId"
                                                    @change="loadAvailability()" :disabled="source !== 'company'"
                                                    required
                                                    class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                                                    <option value="">Choose a warehouse</option>

                                                    <template x-for="warehouse in warehouses" :key="warehouse.id">
                                                        <option :value="warehouse.id" x-text="warehouse.name">
                                                        </option>
                                                    </template>
                                                </select>

                                                <p x-show="errors.warehouse_id"
                                                    x-text="errors.warehouse_id ? errors.warehouse_id[0] : ''"
                                                    class="mt-1 text-xs text-red-600"></p>

                                                <p x-show="availabilityLoading" class="mt-1 text-xs text-gray-500">
                                                    Checking warehouse availability...
                                                </p>

                                                <p x-show="availabilityError" x-text="availabilityError"
                                                    class="mt-1 text-xs text-red-600"></p>
                                            </div>
                                        </div>

                                        {{-- CUSTOMER-SUPPLIED PART --}}
                                        <div x-show="source === 'customer'" x-cloak class="space-y-3">
                                            <div class="rounded-lg border border-purple-100 bg-purple-50 px-3 py-2">
                                                <p class="text-xs leading-5 text-purple-700">
                                                    This part is provided by the customer. It will be recorded in the
                                                    repair activity but will not deduct company inventory.
                                                </p>
                                            </div>

                                            <div>
                                                <label class="mb-1.5 block text-xs font-semibold text-gray-700">
                                                    Part Name
                                                    <span class="text-red-500">*</span>
                                                </label>

                                                <input type="text" name="part_name" x-model="customerPartName"
                                                    :disabled="source !== 'customer'" maxlength="150"
                                                    placeholder="Enter part name"
                                                    class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-purple-500 focus:outline-none focus:ring-1 focus:ring-purple-500">

                                                <p x-show="errors.part_name"
                                                    x-text="errors.part_name ? errors.part_name[0] : ''"
                                                    class="mt-1 text-xs text-red-600"></p>
                                            </div>

                                            <div>
                                                <label class="mb-1.5 block text-xs font-semibold text-gray-700">
                                                    Part Code
                                                    <span class="font-normal text-gray-400">(Optional)</span>
                                                </label>

                                                <input type="text" name="part_code" x-model="customerPartCode"
                                                    :disabled="source !== 'customer'" maxlength="50"
                                                    placeholder="Enter part code or number"
                                                    class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-purple-500 focus:outline-none focus:ring-1 focus:ring-purple-500">

                                                <p x-show="errors.part_code"
                                                    x-text="errors.part_code ? errors.part_code[0] : ''"
                                                    class="mt-1 text-xs text-red-600"></p>
                                            </div>
                                        </div>

                                        {{-- QUANTITY --}}
                                        <div>
                                            <label class="mb-1.5 block text-xs font-semibold text-gray-700">
                                                Quantity
                                                <span class="text-red-500">*</span>
                                            </label>

                                            <input type="number" name="quantity" min="0.001" step="0.001"
                                                x-model="quantity" required placeholder="Enter quantity"
                                                class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">

                                            <p x-show="errors.quantity"
                                                x-text="errors.quantity ? errors.quantity[0] : ''"
                                                class="mt-1 text-xs text-red-600"></p>
                                        </div>

                                        {{-- GENERAL ERROR --}}
                                        <div x-cloak x-show="generalError"
                                            class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
                                            x-text="generalError"></div>
                                    </div>

                                    {{-- FOOTER --}}
                                    <div
                                        class="flex justify-end gap-2 border-t border-gray-100 bg-gray-50/50 px-4 py-3">
                                        <button type="button" @click="showForm = false; resetForm()"
                                            :disabled="submitting"
                                            class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 disabled:opacity-50">
                                            Cancel
                                        </button>

                                        <button type="submit"
                                            :disabled="!canManageRepairActivity ||
                                                !quantity ||
                                                Number(quantity) <= 0 ||
                                                submitting ||
                                                (source === 'company' && (!selectedPartId || !selectedWarehouseId)) ||
                                                (source === 'customer' && !customerPartName.trim())"
                                            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                                            <svg x-show="submitting" class="h-4 w-4 animate-spin" fill="none"
                                                viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10"
                                                    stroke="currentColor" stroke-width="4" />
                                                <path class="opacity-75" fill="currentColor"
                                                    d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z" />
                                            </svg>

                                            <span x-text="submitting ? 'Adding...' : 'Add Part'"></span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- REPAIR ACTIVITY ATTACHMENTS --}}
                    <div class="p-4">
                        @include('maintenance.partials.defect-attachments', [
                            'maintenance' => $maintenance,
                            'visit' => $visit,
                            'recordDefect' => $recordDefect,
                            'repairWork' => $repairWork,
                            'canManageAttachments' => $canManageRepairActivity,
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
    storeUrl: @js(route('maintenance.repair-works.store', [$maintenance, $visit, $recordDefect])),
    visitId: {{ $visit->id }},
    defectId: {{ $recordDefect->id }}
})"
    x-effect="
        if (!canManageRepairActivity && show) {
            closeModal();
        }
    "
    @open-repair-modal.window="
        Number($event.detail.visitId) === Number(visitId) &&
        Number($event.detail.defectId) === Number(defectId) &&
        canManageRepairActivity &&
        openModal($event.detail)
    "
    @keydown.escape.window="closeModal()" x-cloak>
    {{-- BACKDROP --}}
    <div x-show="show && canManageRepairActivity" x-transition.opacity
        class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-gray-900/30 p-3 sm:p-4"
        @click.self="closeModal()">
        {{-- MODAL --}}
        <div x-show="show && canManageRepairActivity" x-transition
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
            <form method="POST" :action="mode === 'edit' ? updateUrl : storeUrl"
                @submit.prevent="
                    if (canManageRepairActivity) {
                        submitModal($event);
                    }
                ">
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
                            placeholder="Describe the repair work performed..."
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-gray-500 focus:outline-none focus:ring-0"></textarea>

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

                        <textarea name="remarks" x-model="remarks" rows="2" maxlength="5000" placeholder="Additional notes..."
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-gray-500 focus:outline-none focus:ring-0"></textarea>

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

                    <button type="submit" :disabled="saving || !canManageRepairActivity"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                        <svg x-show="saving" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4" />
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z" />
                        </svg>

                        <span
                            x-text="saving
                                ? 'Saving...'
                                : (mode === 'edit' ? 'Save Changes' : 'Add Activity')"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
