<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Record
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Asset
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Performed By
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Performed At
                    </th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Status
                    </th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Actions
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
                @forelse ($scheduleReplacements as $record)
                    @php
                        $asset = $record->vehicle ?? $record->crane;

                        $assetType = $record->asset_type ?? ($record->crane_id ? 'crane' : 'vehicle');

                        $assetName = $asset?->name ?? 'Unknown Asset';

                        $assetCode = $asset?->vehicle_code ?? ($asset?->crane_code ?? '—');

                        $statusClasses = match ($record->status) {
                            'draft' => 'bg-gray-100 text-gray-700',
                            'submitted' => 'bg-blue-100 text-blue-700',
                            'returned' => 'bg-amber-100 text-amber-700',
                            'approved' => 'bg-green-100 text-green-700',
                            default => 'bg-gray-100 text-gray-700',
                        };
                    @endphp

                    <tr class="hover:bg-gray-50">
                        <td class="whitespace-nowrap px-5 py-4">
                            <a href="{{ route('schedule-replacements.show', $record) }}"
                                class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                                {{ $record->schedule_replacement_no ?? 'SR-' . $record->id }}
                            </a>
                        </td>

                        <td class="px-5 py-4">
                            <p class="text-sm font-medium text-gray-900">
                                {{ $assetName }}
                            </p>
                            <p class="mt-0.5 text-xs text-gray-500">
                                {{ ucfirst($assetType) }} · {{ $assetCode }}
                            </p>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                            {{ $record->performedBy?->name ?? '—' }}
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                            {{ $record->performed_at?->format('d M Y, h:i A') ?? '—' }}
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $statusClasses }}">
                                {{ ucfirst($record->status) }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('schedule-replacements.show', $record) }}"
                                class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                View
                            </a>

                            @if ($record->isEditable())
                                <a href="{{ route('schedule-replacements.edit', $record) }}"
                                    class="ml-3 text-sm font-medium text-gray-600 hover:text-gray-900">
                                    Edit
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center">
                            <p class="text-sm font-medium text-gray-700">
                                No schedule replacement records found
                            </p>
                            <p class="mt-1 text-xs text-gray-500">
                                Try changing your search filters or create a new record.
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($scheduleReplacements->hasPages())
        <div class="border-t border-gray-200 px-5 py-4">
            {{ $scheduleReplacements->links() }}
        </div>
    @endif
</div>
