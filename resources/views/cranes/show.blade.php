@extends('layouts.app')

@section('title', 'Crane Details')

@section('content')
    <div class="mx-auto max-w-7xl space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <div class="mb-2 flex items-center gap-2 text-sm text-gray-500">
                    <a href="{{ route('cranes.index') }}" class="hover:text-blue-600">
                        Cranes
                    </a>
                    <span>/</span>
                    <span class="text-gray-700">{{ $crane->crane_code }}</span>
                </div>

                <h1 class="text-2xl font-bold text-gray-800">
                    {{ $crane->crane_name ?: $crane->crane_code }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Crane Code: {{ $crane->crane_code }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">

                <a href="{{ route('cranes.index') }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6" />
                    </svg>
                    Back
                </a>

                @if (auth()->user()->role->value === 'admin')
                    <a href="{{ route('cranes.edit', $crane) }}"
                        class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="m16.862 4.487 2.651 2.651M4 20l4.5-1 11.5-11.5a1.875 1.875 0 0 0-2.651-2.651L5.849 16.349 4 20Z" />
                        </svg>
                        Edit Crane
                    </a>
                @endif

            </div>
        </div>

        {{-- Status and Basic Information --}}
        <div class="rounded-xl bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">

                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 21h18M5 21V7h14v14M9 7V4h6v3M8 11h2m4 0h2M8 15h2m4 0h2M11 21v-3h2v3" />
                        </svg>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Crane Type</p>
                        <p class="mt-1 text-xl font-bold text-gray-800">
                            {{ $crane->crane_type }}
                        </p>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $crane->manufacturer ?: 'Manufacturer not specified' }}
                            @if ($crane->model)
                                · {{ $crane->model }}
                            @endif
                        </p>
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-xs font-medium uppercase tracking-wide text-gray-500">
                        Current Status
                    </p>

                    @if ($crane->status === 'active')
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-green-50 px-3 py-1.5 text-sm font-semibold text-green-700">
                            <span class="h-2 w-2 rounded-full bg-green-500"></span>
                            Active
                        </span>
                    @elseif ($crane->status === 'maintenance')
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-sm font-semibold text-amber-700">
                            <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                            Maintenance
                        </span>
                    @else
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-1.5 text-sm font-semibold text-red-700">
                            <span class="h-2 w-2 rounded-full bg-red-500"></span>
                            Out of Service
                        </span>
                    @endif
                </div>

            </div>
        </div>

        {{-- Main Information Grid --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

            {{-- Crane Information --}}
            <section class="rounded-xl bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex items-center gap-2 border-b border-gray-100 pb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-600" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <h2 class="font-semibold text-gray-800">Crane Information</h2>
                </div>

                <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                    <div>
                        <dt class="text-sm text-gray-500">Crane Code</dt>
                        <dd class="mt-1 font-medium text-gray-800">
                            {{ $crane->crane_code }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm text-gray-500">Crane Type</dt>
                        <dd class="mt-1 font-medium text-gray-800">
                            {{ $crane->crane_type }}
                        </dd>
                    </div>

                    <div class="sm:col-span-2">
                        <dt class="text-sm text-gray-500">Crane Name</dt>
                        <dd class="mt-1 font-medium text-gray-800">
                            {{ $crane->crane_name ?: '—' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm text-gray-500">Manufacturer</dt>
                        <dd class="mt-1 font-medium text-gray-800">
                            {{ $crane->manufacturer ?: '—' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm text-gray-500">Model</dt>
                        <dd class="mt-1 font-medium text-gray-800">
                            {{ $crane->model ?: '—' }}
                        </dd>
                    </div>

                    <div class="sm:col-span-2">
                        <dt class="text-sm text-gray-500">Serial Number</dt>
                        <dd class="mt-1 font-medium text-gray-800">
                            {{ $crane->serial_number ?: '—' }}
                        </dd>
                    </div>

                </dl>
            </section>

            {{-- Customer Information --}}
            <section class="rounded-xl bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex items-center gap-2 border-b border-gray-100 pb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-600" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m16-11a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM20 8a4 4 0 0 1 0 8m2 5v-2a4 4 0 0 0-3-3.87" />
                    </svg>
                    <h2 class="font-semibold text-gray-800">Customer Information</h2>
                </div>

                @if ($crane->customer)
                    <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                        <div class="sm:col-span-2">
                            <dt class="text-sm text-gray-500">Customer Name</dt>
                            <dd class="mt-1 font-medium text-gray-800">
                                {{ $crane->customer->name }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm text-gray-500">Customer Code</dt>
                            <dd class="mt-1 font-medium text-gray-800">
                                {{ $crane->customer->customer_code }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm text-gray-500">Contact Person</dt>
                            <dd class="mt-1 font-medium text-gray-800">
                                {{ $crane->customer->contact_person ?: '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm text-gray-500">Phone</dt>
                            <dd class="mt-1 font-medium text-gray-800">
                                {{ $crane->customer->phone ?: '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm text-gray-500">Email</dt>
                            <dd class="mt-1 break-all font-medium text-gray-800">
                                {{ $crane->customer->email ?: '—' }}
                            </dd>
                        </div>

                        <div class="sm:col-span-2">
                            <dt class="text-sm text-gray-500">Address</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm text-gray-800">
                                {{ $crane->customer->address ?: '—' }}
                            </dd>
                        </div>

                    </dl>
                @else
                    <p class="py-6 text-center text-sm text-gray-500">
                        No customer information available.
                    </p>
                @endif
            </section>

            {{-- Installation Information --}}
            <section class="rounded-xl bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex items-center gap-2 border-b border-gray-100 pb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-600" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <h2 class="font-semibold text-gray-800">Installation Information</h2>
                </div>

                <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                    <div>
                        <dt class="text-sm text-gray-500">Installation Date</dt>
                        <dd class="mt-1 font-medium text-gray-800">
                            {{ $crane->installation_date?->format('d M Y') ?? '—' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm text-gray-500">Registered On</dt>
                        <dd class="mt-1 font-medium text-gray-800">
                            {{ $crane->created_at?->format('d M Y') ?? '—' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm text-gray-500">Last Updated</dt>
                        <dd class="mt-1 font-medium text-gray-800">
                            {{ $crane->updated_at?->format('d M Y, H:i') ?? '—' }}
                        </dd>
                    </div>

                </dl>
            </section>

            {{-- Additional Information --}}
            <section class="rounded-xl bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex items-center gap-2 border-b border-gray-100 pb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-600" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
                    </svg>
                    <h2 class="font-semibold text-gray-800">Additional Information</h2>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">Notes</dt>
                    <dd class="mt-2 whitespace-pre-line text-sm leading-6 text-gray-700">
                        {{ $crane->notes ?: 'No additional notes.' }}
                    </dd>
                </div>
            </section>

            <section class="w-full min-w-0 lg:col-span-2">
                {{-- Crane Attachments --}}
                <div x-data="vehicleAttachmentPreviews(
                    @js(
    $crane->attachments
        ->map(
            fn($attachment) => [
                'id' => $attachment->id,
                'name' => $attachment->original_name,
                'size' => $attachment->file_size,
                'extension' => strtolower(pathinfo($attachment->original_name, PATHINFO_EXTENSION)),
                'url' => Storage::disk('public')->url($attachment->file_path),
                'preview' => null,
            ],
        )
        ->values(),
)
                )" x-init="initialize()"
                    class="mt-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    {{-- Header --}}
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">
                                Crane Attachments
                            </h3>

                            <p class="text-sm text-gray-500">
                                Documents and pictures associated with this crane.
                            </p>
                        </div>

                        <span class="shrink-0 rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700"
                            x-text="files.length + ' Files'"></span>
                    </div>

                    {{-- Attachment List --}}
                    <div>
                        <template x-for="attachment in visibleFiles" :key="attachment.id">
                            <div class="flex items-center gap-3 border-t border-gray-100 py-3">

                                {{-- Thumbnail --}}
                                <a :href="attachment.url" target="_blank" rel="noopener noreferrer"
                                    class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-50"
                                    :title="'View ' + attachment.name">
                                    {{-- Image or PDF preview --}}
                                    <template x-if="attachment.preview">
                                        <img :src="attachment.preview" :alt="attachment.name"
                                            class="h-full w-full object-cover">
                                    </template>

                                    {{-- Fallback document icon --}}
                                    <template x-if="!attachment.preview">
                                        <div class="flex flex-col items-center justify-center gap-1">
                                            <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                                    d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M8 13h8M8 17h8" />
                                            </svg>

                                            <span class="text-[9px] font-semibold uppercase text-gray-500"
                                                x-text="attachment.extension"></span>
                                        </div>
                                    </template>
                                </a>

                                {{-- File Information --}}
                                <div class="min-w-0 flex-1">
                                    <a :href="attachment.url" target="_blank" rel="noopener noreferrer"
                                        class="block truncate text-sm font-medium text-gray-800 hover:text-blue-600"
                                        x-text="attachment.name" :title="attachment.name"></a>

                                    <p class="mt-1 text-xs text-gray-500">
                                        <span x-text="(attachment.size / 1024).toFixed(1) + ' KB'"></span>
                                        <span class="mx-1">·</span>
                                        <span class="uppercase" x-text="attachment.extension"></span>
                                    </p>
                                </div>

                                {{-- View Button --}}
                                <a :href="attachment.url" target="_blank" rel="noopener noreferrer"
                                    :aria-label="'View ' + attachment.name"
                                    class="shrink-0 rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-blue-600">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z" />
                                    </svg>
                                </a>

                            </div>
                        </template>
                    </div>

                    {{-- Empty State --}}
                    <template x-if="files.length === 0">
                        <div class="border-t border-gray-100 py-8 text-center">
                            <svg class="mx-auto mb-2 h-8 w-8 text-gray-300" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6" />
                            </svg>

                            <p class="text-sm text-gray-500">
                                No attachments uploaded for this crane.
                            </p>
                        </div>
                    </template>

                    {{-- Show More / Show Less --}}
                    <div x-show="files.length > 5"
                        class="mt-3 flex items-center justify-center gap-3 border-t border-gray-100 pt-3">
                        {{-- Show More --}}
                        <button type="button" x-show="hasMore" @click="loadMore()"
                            class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium text-blue-600 transition hover:bg-blue-50">
                            Show more

                            <span class="text-xs text-gray-400"
                                x-text="'(' + (files.length - visibleCount) + ' remaining)'"></span>

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        {{-- Show Less --}}
                        <button type="button" x-show="visibleCount > 5" @click="visibleCount = 5"
                            class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100">
                            Show less

                            <svg class="h-4 w-4 rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                    </div>
                </div>

        </div>
        </section>

        {{-- Danger Zone --}}
        @if (auth()->user()->role->value === 'admin')
            <section class="rounded-xl border border-red-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="font-semibold text-red-700">Danger Zone</h2>

                <p class="mt-1 text-sm text-gray-500">
                    Deleting this crane will remove it from the active crane list.
                </p>

                @if ($crane->status === 'maintenance')
                    <div class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-700">
                        This crane cannot be deleted while maintenance is active.
                    </div>
                @else
                    <form method="POST" action="{{ route('cranes.destroy', $crane) }}" class="mt-4"
                        onsubmit="return confirm('Are you sure you want to delete this crane? This action cannot be undone easily.')">
                        @csrf
                        @method('DELETE')

                        <button type="submit"
                            class="rounded-lg border border-red-300 px-4 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50">
                            Delete Crane
                        </button>
                    </form>
                @endif
            </section>
        @endif

    </div>
@endsection
