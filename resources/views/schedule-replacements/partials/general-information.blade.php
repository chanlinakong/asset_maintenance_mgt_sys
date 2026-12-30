@php
    $performedAt = old(
        'performed_at',
        $scheduleReplacement?->performed_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i'),
    );
@endphp

<section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
    <div class="mb-5">
        <h2 class="text-base font-semibold text-gray-900">
            General Information
        </h2>
        <p class="mt-1 text-sm text-gray-500">
            Basic information about this replacement activity.
        </p>
    </div>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

        {{-- Vehicle --}}
        <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                Vehicle
            </label>

            <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5">
                <p class="text-sm font-medium text-gray-900">
                    {{ $asset->vehicle_code }}
                    — {{ $asset->vehicle_name ?? $asset->name }}
                </p>
            </div>
        </div>

        {{-- Performed By --}}
        <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                Performed By
            </label>

            <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5">
                <p class="text-sm font-medium text-gray-900">
                    {{ $scheduleReplacement?->performedBy?->name ?? auth()->user()->name }}
                </p>
            </div>

            <p class="mt-1 text-xs text-gray-500">
                The signed-in user is recorded as the performer.
            </p>
        </div>

        {{-- Performed At --}}
        <div>
            <label for="performed_at" class="mb-1.5 block text-sm font-medium text-gray-700">
                Performed At <span class="text-red-500">*</span>
            </label>

            <input type="datetime-local" id="performed_at" name="performed_at" value="{{ $performedAt }}" required
                class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

            @error('performed_at')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Status --}}
        <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                Record Status
            </label>

            <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5">
                <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                    {{ ucfirst($scheduleReplacement?->status ?? 'draft') }}
                </span>
            </div>

            <p class="mt-1 text-xs text-gray-500">
                New records are saved as drafts.
            </p>
        </div>

        {{-- General Notes --}}
        <div class="md:col-span-2">
            <label for="general_notes" class="mb-1.5 block text-sm font-medium text-gray-700">
                General Notes
            </label>

            <textarea id="general_notes" name="general_notes" rows="3" placeholder="Enter general replacement notes..."
                class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('general_notes', $scheduleReplacement?->general_notes) }}</textarea>

            @error('general_notes')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

    </div>
</section>
