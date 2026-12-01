<table class="min-w-full text-left text-sm">

    <thead class="bg-gray-50">
        <tr>
            <th class="px-6 py-3">Part</th>
            <th class="px-6 py-3">Category</th>
            <th class="px-6 py-3">Unit</th>
            <th class="px-6 py-3 text-right">Default Cost</th>
            <th class="px-6 py-3 text-right">Stock</th>
            <th class="px-6 py-3">Status</th>
            <th class="px-6 py-3 text-right">Actions</th>
        </tr>
    </thead>

    <tbody class="divide-y">

        @forelse($parts as $part)

            <tr>

                {{-- Part --}}
                <td class="px-6 py-4">
                    <div class="font-medium text-gray-900">
                        {{ $part->name }}
                    </div>

                    <div class="mt-1 text-xs text-gray-500">
                        {{ $part->part_code ?: 'No code' }}
                    </div>
                </td>

                {{-- Category --}}
                <td class="px-6 py-4 text-gray-700">
                    {{ $part->category ?: '-' }}
                </td>

                {{-- Unit --}}
                <td class="px-6 py-4 text-gray-700">
                    {{ $part->unit }}
                </td>

                {{-- Default Cost --}}
                <td class="px-6 py-4 text-right whitespace-nowrap">
                    <span class="font-medium text-gray-900">
                        ${{ number_format((float) $part->default_unit_cost, 2) }}
                    </span>
                </td>

                {{-- Stock --}}
                <td class="px-6 py-4 text-right whitespace-nowrap">
                    <span class="font-medium text-gray-900">
                        {{ number_format($part->stock_quantity, 3) }}
                    </span>
                </td>

                {{-- Status --}}
                <td class="px-6 py-4">

                    @if($part->is_active)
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
                <td class="px-6 py-4 whitespace-nowrap">

                    <div class="flex justify-end gap-2">

                        <a href="{{ route('parts.edit', $part) }}" class="rounded-lg border border-blue-500 px-3 py-1.5 text-sm font-medium text-blue-600 transition-colors
                                   hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700
                                   focus:outline-none">
                            Edit
                        </a>

                        <form action="{{ route('parts.toggle-active', $part) }}" method="POST"
                            onsubmit="return confirm('Are you sure you want to {{ $part->is_active ? 'deactivate' : 'activate' }} this part?')">

                            @csrf
                            @method('PATCH')

                            <button type="submit" class="rounded-lg border px-3 py-1.5 text-sm font-medium transition-colors
                                    {{ $part->is_active
            ? 'text-red-600 hover:border-red-300 hover:bg-red-50'
            : 'text-green-600 hover:border-green-300 hover:bg-green-50' }}">

                                {{ $part->is_active ? 'Deactivate' : 'Activate' }}

                            </button>

                        </form>

                    </div>

                </td>

            </tr>

        @empty

            <tr>
                <td colspan="7" class="px-6 py-10 text-center text-gray-500">
                    No spare parts found.
                </td>
            </tr>

        @endforelse

    </tbody>

</table>

{{ $parts->links('vendors.pagination.custom') }}