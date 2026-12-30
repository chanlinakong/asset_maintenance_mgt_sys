<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">

        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-left font-semibold text-gray-600">
                    Warehouse
                </th>

                <th class="px-4 py-3 text-left font-semibold text-gray-600">
                    Part
                </th>

                <th class="px-4 py-3 text-right font-semibold text-gray-600">
                    Minimum
                </th>

                <th class="px-4 py-3 text-right font-semibold text-gray-600">
                    Maximum
                </th>

                <th class="px-4 py-3 text-right font-semibold text-gray-600">
                    Reorder Level
                </th>

                <th class="px-4 py-3 text-right font-semibold text-gray-600">
                    Reorder Quantity
                </th>

                <th class="px-4 py-3 text-center font-semibold text-gray-600">
                    Lead Time
                </th>

                <th class="px-4 py-3 text-right font-semibold text-gray-600">
                    Actions
                </th>
            </tr>
        </thead>

        <tbody class="divide-y divide-gray-100 bg-white">

            @forelse ($settings as $setting)
                <tr class="hover:bg-gray-50">

                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-900">
                            {{ $setting->warehouse?->name ?? 'Deleted warehouse' }}
                        </div>

                        <div class="text-xs text-gray-500">
                            {{ $setting->warehouse?->warehouse_code ?? '—' }}

                            @if ($setting->warehouse && !$setting->warehouse->is_active)
                                <span class="ml-1 text-amber-600">(Inactive)</span>
                            @endif
                        </div>
                    </td>

                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-900">
                            {{ $setting->part?->name ?? 'Deleted part' }}
                        </div>

                        <div class="text-xs text-gray-500">
                            {{ $setting->part?->part_code ?? '—' }}

                            @if ($setting->part && !$setting->part->is_active)
                                <span class="ml-1 text-amber-600">(Inactive)</span>
                            @endif
                        </div>
                    </td>

                    <td class="px-4 py-3 text-right tabular-nums text-gray-700">
                        {{ number_format((float) $setting->minimum_stock, 3) }}
                    </td>

                    <td class="px-4 py-3 text-right tabular-nums text-gray-700">
                        {{ $setting->maximum_stock !== null ? number_format((float) $setting->maximum_stock, 3) : '—' }}
                    </td>

                    <td class="px-4 py-3 text-right tabular-nums text-gray-700">
                        {{ number_format((float) $setting->reorder_level, 3) }}
                    </td>

                    <td class="px-4 py-3 text-right tabular-nums text-gray-700">
                        {{ number_format((float) $setting->reorder_quantity, 3) }}
                    </td>

                    <td class="px-4 py-3 text-center text-gray-700">
                        {{ $setting->lead_time_days !== null ? $setting->lead_time_days . ' days' : '—' }}
                    </td>

                    <td class="px-4 py-3">
                        <div class="flex items-center justify-end gap-3">

                            <a href="{{ route('warehouse-part-settings.edit', $setting) }}"
                                class="font-medium text-gray-700 hover:text-gray-900">
                                Edit
                            </a>

                            <form action="{{ route('warehouse-part-settings.destroy', $setting) }}" method="POST"
                                onsubmit="return confirm('Delete these warehouse part settings?')">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="font-medium text-red-600 hover:text-red-800">
                                    Delete
                                </button>
                            </form>

                        </div>
                    </td>

                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-4 py-12 text-center text-gray-500">
                        No warehouse part settings found.
                    </td>
                </tr>
            @endforelse

        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $settings->links('vendors.pagination.custom') }}
</div>
