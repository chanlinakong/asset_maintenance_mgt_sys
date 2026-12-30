<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Warehouse
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Location
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Contact
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Status
                    </th>
                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Actions
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200 bg-white">
                @forelse ($warehouses as $warehouse)
                    <tr class="hover:bg-gray-50">
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="text-sm font-medium text-gray-900">
                                {{ $warehouse->name }}
                            </div>
                            <div class="mt-1 text-xs text-gray-500">
                                {{ $warehouse->warehouse_code }}
                            </div>
                        </td>

                        <td class="max-w-xs px-6 py-4">
                            <div class="truncate text-sm text-gray-700">
                                {{ $warehouse->address ?: '—' }}
                            </div>
                        </td>

                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="text-sm text-gray-900">
                                {{ $warehouse->manager_name ?: '—' }}
                            </div>
                            <div class="mt-1 text-xs text-gray-500">
                                {{ $warehouse->phone ?: '—' }}
                            </div>
                        </td>

                        <td class="whitespace-nowrap px-6 py-4">
                            @if ($warehouse->is_active)
                                <span class="inline-flex rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                    Active
                                </span>
                            @else
                                <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                                    Inactive
                                </span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-3">
                                <a href="{{ route('warehouses.edit', $warehouse) }}"
                                    class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                    Edit
                                </a>

                                <form
                                    action="{{ route('warehouses.toggle-active', $warehouse) }}"
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to {{ $warehouse->is_active ? 'deactivate' : 'activate' }} this warehouse?')"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit"
                                        class="text-sm font-medium {{ $warehouse->is_active ? 'text-red-600 hover:text-red-800' : 'text-green-600 hover:text-green-800' }}">
                                        {{ $warehouse->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center">
                            <p class="text-sm font-medium text-gray-900">
                                No warehouses found
                            </p>
                            <p class="mt-1 text-sm text-gray-500">
                                Try changing your search or add a warehouse.
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($warehouses->hasPages())
        <div class="border-t border-gray-200 px-4 py-3">
            {{ $warehouses->links('vendors.pagination.custom') }}
        </div>
    @endif
</div>

