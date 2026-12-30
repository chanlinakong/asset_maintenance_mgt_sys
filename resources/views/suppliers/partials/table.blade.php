
<table class="min-w-full text-left text-sm">

    <thead class="bg-gray-50">
        <tr>
            <th class="px-6 py-3">Supplier</th>
            <th class="px-6 py-3">Contact Person</th>
            <th class="px-6 py-3">Phone / Email</th>
            <th class="px-6 py-3">Tax ID</th>
            <th class="px-6 py-3">Status</th>
            <th class="px-6 py-3 text-right">Actions</th>
        </tr>
    </thead>

    <tbody class="divide-y">

        @forelse($suppliers as $supplier)

            <tr>

                {{-- Supplier --}}
                <td class="px-6 py-4">
                    <div class="font-medium text-gray-900">
                        {{ $supplier->name }}
                    </div>

                    <div class="mt-1 text-xs text-gray-500">
                        {{ $supplier->supplier_code }}
                    </div>
                </td>

                {{-- Contact Person --}}
                <td class="px-6 py-4 text-gray-700">
                    {{ $supplier->contact_person ?: '-' }}
                </td>

                {{-- Contact Details --}}
                <td class="px-6 py-4">
                    <div class="text-gray-700">
                        {{ $supplier->phone ?: '-' }}
                    </div>

                    @if($supplier->email)
                        <div class="mt-1 text-xs text-gray-500">
                            {{ $supplier->email }}
                        </div>
                    @endif
                </td>

                {{-- Tax ID --}}
                <td class="px-6 py-4 text-gray-700">
                    {{ $supplier->tax_identification_number ?: '-' }}
                </td>

                {{-- Status --}}
                <td class="px-6 py-4">

                    @if($supplier->is_active)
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

                        <a href="{{ route('suppliers.edit', $supplier) }}"
                            class="rounded-lg border border-blue-500 px-3 py-1.5 text-sm font-medium text-blue-600 transition-colors hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700">
                            Edit
                        </a>

                        <form action="{{ route('suppliers.toggle-active', $supplier) }}"
                            method="POST"
                            onsubmit="return confirm('Are you sure you want to {{ $supplier->is_active ? 'deactivate' : 'activate' }} this supplier?')">

                            @csrf
                            @method('PATCH')

                            <button type="submit"
                                class="rounded-lg border px-3 py-1.5 text-sm font-medium transition-colors
                                {{ $supplier->is_active
                                    ? 'text-red-600 hover:border-red-300 hover:bg-red-50'
                                    : 'text-green-600 hover:border-green-300 hover:bg-green-50' }}">

                                {{ $supplier->is_active ? 'Deactivate' : 'Activate' }}

                            </button>

                        </form>

                    </div>

                </td>

            </tr>

        @empty

            <tr>
                <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                    No suppliers found.
                </td>
            </tr>

        @endforelse

    </tbody>

</table>

{{ $suppliers->links('vendors.pagination.custom') }}
