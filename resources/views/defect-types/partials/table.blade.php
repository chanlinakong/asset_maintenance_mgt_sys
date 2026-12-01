<div class="overflow-x-auto">
    <table class="min-w-full text-left text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3">#</th>
                <th class="px-6 py-3">Defect Type</th>
                <th class="px-6 py-3">Description</th>
                <th class="px-6 py-3">Status</th>
                <th class="px-6 py-3 text-right">Actions</th>
            </tr>
        </thead>

        <tbody class="divide-y">
            @forelse($defectTypes as $defectType)
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 text-gray-500">
                        {{ $defectTypes->firstItem() + $loop->index }}
                    </td>

                    <td class="px-6 py-4 font-medium text-gray-900">
                        {{ $defectType->name }}
                    </td>

                    <td class="px-6 py-4 text-gray-600">
                        <span class="block max-w-md truncate">
                            {{ $defectType->description ?: '-' }}
                        </span>
                    </td>

                    <td class="px-6 py-4">
                        @if($defectType->is_active)
                            <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                Active
                            </span>
                        @else
                            <span class="inline-flex rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                                Inactive
                            </span>
                        @endif
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex justify-end gap-2">
                            <a href="{{ route('defect-types.edit', $defectType) }}"
                                class="rounded-lg border border-blue-200 px-3 py-1.5 text-sm font-medium text-blue-600 transition-colors
                                       hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700
                                       focus:outline-none">
                                Edit
                            </a>

                            <form method="POST"
                                action="{{ route('defect-types.toggle-active', $defectType) }}"
                                onsubmit="return confirm('Are you sure you want to {{ $defectType->is_active ? 'deactivate' : 'activate' }} this defect type?');">
                                @csrf
                                @method('PATCH')

                                <button type="submit"
                                    class="rounded-lg border px-3 py-1.5 text-sm font-medium transition-colors
                                    {{ $defectType->is_active
                                        ? 'border-red-200 text-red-600 hover:border-red-300 hover:bg-red-50'
                                        : 'border-green-200 text-green-700 hover:border-green-300 hover:bg-green-50' }}">
                                    {{ $defectType->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                        No defect types found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $defectTypes->links('vendors.pagination.custom') }}

