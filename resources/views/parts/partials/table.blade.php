<table class="min-w-full text-left text-sm">

    <thead class="bg-gray-50">
        <tr>
            <th class="px-6 py-3">Part</th>
            <th class="px-6 py-3">Barcode</th>
            <th class="px-6 py-3">Category</th>
            <th class="px-6 py-3">Part Type</th>
            <th class="px-6 py-3">Unit</th>
            <th class="px-6 py-3 text-right">Default Cost</th>
            <th class="px-6 py-3 text-center">Stock Tracking</th>
            <th class="px-6 py-3">Status</th>
            <th class="px-6 py-3 text-right">Actions</th>
        </tr>
    </thead>

    <tbody class="divide-y divide-gray-100">

        @forelse ($parts as $part)

            <tr class="hover:bg-gray-50">

                {{-- Part --}}
                <td class="px-6 py-4">
                    <div class="font-medium text-gray-900">
                        {{ $part->name }}
                    </div>

                    <div class="mt-1 text-xs text-gray-500">
                        {{ $part->part_code }}
                    </div>
                </td>

                {{-- Barcode --}}
                <td class="px-6 py-4 text-gray-700">
                    {{ $part->barcode ?: '—' }}
                </td>

                {{-- Category --}}
                <td class="px-6 py-4 text-gray-700">
                    {{ $part->category?->name ?? '—' }}

                    @if ($part->category && !$part->category->is_active)
                        <span class="mt-1 block text-xs text-amber-600">
                            Inactive
                        </span>
                    @endif
                </td>

                {{-- Part Type --}}
                <td class="px-6 py-4 text-gray-700">
                    {{ $part->partType?->name ?? '—' }}

                    @if ($part->partType && !$part->partType->is_active)
                        <span class="mt-1 block text-xs text-amber-600">
                            Inactive
                        </span>
                    @endif
                </td>

                {{-- Unit --}}
                <td class="px-6 py-4 text-gray-700">
                    {{ $part->partUnit?->abbreviation ?: ($part->partUnit?->name ?? '—') }}
                </td>

                {{-- Default Cost --}}
                <td class="whitespace-nowrap px-6 py-4 text-right">
                    <span class="font-medium text-gray-900">
                        ${{ number_format((float) $part->default_unit_cost, 2) }}
                    </span>
                </td>

                {{-- Stock Tracking --}}
                <td class="px-6 py-4 text-center">
                    @if ($part->is_stock_tracked)
                        <span class="inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">
                            Tracked
                        </span>
                    @else
                        <span class="inline-flex rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600">
                            Not tracked
                        </span>
                    @endif
                </td>

                {{-- Status --}}
                <td class="px-6 py-4">
                    @if ($part->is_active)
                        <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                            Active
                        </span>
                    @else
                        <span class="inline-flex rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                            Inactive
                        </span>
                    @endif
                </td>

                {{-- Actions --}}
                <td class="whitespace-nowrap px-6 py-4">
    <div class="flex justify-end gap-2">

        <a
            href="{{ route('parts.show', $part) }}"
            class="rounded-lg border border-blue-200 px-3 py-1.5 text-sm font-medium text-blue-600 transition-colors hover:bg-blue-50"
        >
            View
        </a>

        <a
            href="{{ route('parts.edit', $part) }}"
            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50"
        >
            Edit
        </a>

        <form
            action="{{ route('parts.toggle-active', $part) }}"
            method="POST"
            onsubmit="return confirm('Are you sure you want to {{ $part->is_active ? 'deactivate' : 'activate' }} this part?')"
        >
            @csrf
            @method('PATCH')

            <button
                type="submit"
                class="rounded-lg border px-3 py-1.5 text-sm font-medium transition-colors
                    {{ $part->is_active
                        ? 'border-red-200 text-red-600 hover:bg-red-50'
                        : 'border-green-200 text-green-600 hover:bg-green-50' }}"
            >
                {{ $part->is_active ? 'Deactivate' : 'Activate' }}
            </button>
        </form>

    </div>
</td>

            </tr>

        @empty

            <tr>
                <td colspan="9" class="px-6 py-10 text-center text-gray-500">
                    No spare parts found.
                </td>
            </tr>

        @endforelse

    </tbody>

</table>

<div class="border-t border-gray-100 px-4 py-3">
    {{ $parts->links('vendors.pagination.custom') }}
</div>