@php
    $scheduleReplacement = $scheduleReplacement ?? null;
    $isEdit = $isEdit ?? false;
    $oldResults = $oldResults ?? [];

    $formAction = $isEdit
        ? route('schedule-replacements.update', $scheduleReplacement)
        : route('schedule-replacements.store');

    $performedAt = old(
        'performed_at',
        $scheduleReplacement?->performed_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i'),
    );

    $editResults = [];

    if ($isEdit) {
        $editResults = $scheduleReplacement->results
            ->mapWithKeys(function ($result) {
                return [
                    (string) $result->id => [
                        'id' => $result->id,
                        'item_id' => $result->schedule_replacement_item_id,
                        'name' => $result->item_name_snapshot,
                        'is_completed' => (bool) $result->is_completed,
                        'other' => $result->other ?? '',

                        'parts' => $result->parts
                            ->map(function ($part) {
                                return [
                                    'id' => $part->id,
                                    'key' => 'part-' . $part->id,
                                    'is_customer_part' => (bool) $part->is_customer_part,
                                    'part_id' => $part->part_id ? (string) $part->part_id : '',
                                    'warehouse_id' => $part->warehouse_id ? (string) $part->warehouse_id : '',
                                    'part_code' => $part->part_code_snapshot ?? '',
                                    'part_name' => $part->part_name_snapshot ?? '',
                                    'warehouse_name' => $part->warehouse_name_snapshot ?? '',
                                    'quantity' => $part->quantity,
                                ];
                            })
                            ->values()
                            ->all(),
                    ],
                ];
            })
            ->all();
    }

    $checklistData = $checklistItems
        ->map(
            fn($item) => [
                'id' => $item->id,
                'name' => $item->name,
            ],
        )
        ->values();

    $partsData = $parts
        ->map(
            fn($part) => [
                'id' => (string) $part->id,
                'code' => $part->part_code,
                'name' => $part->name,
            ],
        )
        ->values();

    $warehousesData = $warehouses
        ->map(
            fn($warehouse) => [
                'id' => (string) $warehouse->id,
                'code' => $warehouse->warehouse_code,
                'name' => $warehouse->name,
            ],
        )
        ->values();
@endphp

<form action="{{ $formAction }}" method="POST" x-data="scheduleReplacementForm(
    @js($checklistData),
    @js($oldResults),
    @js($editResults),
    @js($partsData),
    @js($warehousesData)
)" @keydown.escape.window="closePartsModal()"
    class="space-y-6">
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- The Create page has already selected the vehicle using GET. --}}
    <input type="hidden" name="asset_type" value="vehicle">

    <input type="hidden" name="vehicle_id" value="{{ $asset->id }}">

    @include('schedule-replacements.partials.general-information')

    @include('schedule-replacements.partials.checklist')

    @include('schedule-replacements.partials.parts-modal')

    <div class="flex flex-col-reverse gap-3 border-t border-gray-200 pt-5 sm:flex-row sm:justify-end">

        <a href="{{ $isEdit ? route('schedule-replacements.show', $scheduleReplacement) : route('schedule-replacements.index') }}"
            class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Cancel
        </a>

        <button type="submit"
            class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            {{ $isEdit ? 'Update Schedule Replacement' : 'Save as Draft' }}
        </button>

    </div>
</form>
