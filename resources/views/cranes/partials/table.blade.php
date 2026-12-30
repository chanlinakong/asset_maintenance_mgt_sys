@php
    $isAdmin = auth()->user()->role->value === 'admin';
@endphp

<div class="overflow-hidden rounded-xl bg-white shadow-sm">

    {{-- Result Summary --}}
    <div class="flex flex-col gap-2 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="font-semibold text-gray-800">Crane List</h2>
            <p class="mt-1 text-sm text-gray-500">
                Showing {{ $cranes->firstItem() ?? 0 }}
                to {{ $cranes->lastItem() ?? 0 }}
                of {{ $cranes->total() }} cranes
            </p>
        </div>
    </div>

    {{-- Desktop Table --}}
    <div class="hidden overflow-x-auto md:block">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th
                        class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Crane
                    </th>
                    <th
                        class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Type
                    </th>
                    <th
                        class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Customer
                    </th>
                    <th
                        class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Manufacturer / Model
                    </th>
                    <th
                        class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Status
                    </th>
                    <th
                        class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Actions
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($cranes as $crane)
                    <tr class="transition hover:bg-gray-50">

                        {{-- Crane --}}
                        <td class="whitespace-nowrap px-5 py-4">
                            <a href="{{ route('cranes.show', $crane) }}"
                                class="font-semibold text-blue-600 hover:text-blue-800">
                                {{ $crane->crane_code }}
                            </a>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ $crane->crane_name ?: 'No name provided' }}
                            </p>
                        </td>

                        {{-- Type --}}
                        <td class="whitespace-nowrap px-5 py-4">
                            <span
                                class="inline-flex rounded-md bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                                {{ $crane->crane_type }}
                            </span>
                        </td>

                        {{-- Customer --}}
                        <td class="px-5 py-4">
                            @if ($crane->customer)
                                <p class="text-sm font-medium text-gray-800">
                                    {{ $crane->customer->name }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ $crane->customer->customer_code }}
                                </p>
                            @else
                                <span class="text-sm text-gray-400">No customer assigned</span>
                            @endif
                        </td>

                        {{-- Manufacturer / Model --}}
                        <td class="px-5 py-4">
                            <p class="text-sm text-gray-800">
                                {{ $crane->manufacturer ?: '—' }}
                            </p>
                            <p class="mt-1 text-xs text-gray-500">
                                {{ $crane->model ?: 'No model' }}
                            </p>
                        </td>

                        {{-- Status --}}
                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($crane->status === 'active')
                                <span
                                    class="inline-flex rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                    Active
                                </span>
                            @elseif ($crane->status === 'maintenance')
                                <span
                                    class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                    Maintenance
                                </span>
                            @else
                                <span
                                    class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700">
                                    Out of Service
                                </span>
                            @endif
                        </td>

                        {{-- Actions --}}
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <div class="flex items-center justify-end gap-3">

                                <a href="{{ route('cranes.show', $crane) }}"
                                    class="text-sm font-medium text-blue-600 hover:text-blue-800">
                                    View
                                </a>

                                @if ($isAdmin)
                                    <a href="{{ route('cranes.edit', $crane) }}"
                                        class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                        Edit
                                    </a>

                                    <form method="POST" action="{{ route('cranes.destroy', $crane) }}"
                                        onsubmit="return confirm('Are you sure you want to delete this crane?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                            class="text-sm font-medium text-red-600 hover:text-red-800">
                                            Delete
                                        </button>
                                    </form>
                                @endif

                            </div>
                        </td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center">
                            <p class="font-medium text-gray-700">No cranes found</p>
                            <p class="mt-1 text-sm text-gray-500">
                                Try changing your search or filter criteria.
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Cards --}}
    <div class="divide-y divide-gray-100 md:hidden">
        @forelse ($cranes as $crane)
            <div class="space-y-3 p-4">

                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ route('cranes.show', $crane) }}"
                            class="font-semibold text-blue-600 hover:text-blue-800">
                            {{ $crane->crane_code }}
                        </a>

                        <p class="mt-1 truncate text-sm text-gray-700">
                            {{ $crane->crane_name ?: 'No name provided' }}
                        </p>
                    </div>

                    <div class="shrink-0">
                        @if ($crane->status === 'active')
                            <span
                                class="inline-flex rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                Active
                            </span>
                        @elseif ($crane->status === 'maintenance')
                            <span
                                class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                Maintenance
                            </span>
                        @else
                            <span
                                class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700">
                                Out of Service
                            </span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <p class="text-xs text-gray-500">Crane Type</p>
                        <p class="mt-1 font-medium text-gray-800">{{ $crane->crane_type }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Customer</p>
                        <p class="mt-1 font-medium text-gray-800">
                            {{ $crane->customer?->name ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Manufacturer</p>
                        <p class="mt-1 text-gray-800">{{ $crane->manufacturer ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Model</p>
                        <p class="mt-1 text-gray-800">{{ $crane->model ?: '—' }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-4 border-t border-gray-100 pt-3">
                    <a href="{{ route('cranes.show', $crane) }}"
                        class="text-sm font-medium text-blue-600 hover:text-blue-800">
                        View
                    </a>

                    @if ($isAdmin)
                        <a href="{{ route('cranes.edit', $crane) }}"
                            class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                            Edit
                        </a>

                        <form method="POST" action="{{ route('cranes.destroy', $crane) }}"
                            onsubmit="return confirm('Are you sure you want to delete this crane?')">
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-800">
                                Delete
                            </button>
                        </form>
                    @endif
                </div>

            </div>
        @empty
            <div class="px-5 py-12 text-center">
                <p class="font-medium text-gray-700">No cranes found</p>
                <p class="mt-1 text-sm text-gray-500">
                    Try changing your search or filter criteria.
                </p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if ($cranes->hasPages())
        <div class="crane-pagination border-t border-gray-200 px-4 py-4 sm:px-5">
            {{ $cranes->links('vendors.pagination.custom') }}
        </div>
    @endif

</div>
