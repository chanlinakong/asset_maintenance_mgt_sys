
@if (isset($part) && $part->exists)

    <div
        x-data="partUploads(
            {{ $part->id }},
            @js($part->attachments->map(fn ($file) => [
                'id' => $file->id,
                'name' => $file->original_name,
                'size' => $file->file_size,
                'extension' => strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION)),
                'url' => asset('storage/' . $file->file_path),
                'status' => 'complete',
                'progress' => 100,
                'isExisting' => true,
                'deleting' => false,
            ])->values()),
            @js(route('parts.attachments.store', $part))
        )"
        x-init="initializePreviews()"
        @open-part-uploads.window="openModal($event)"
        @keydown.escape.window="closeModal()"
    >
        <div class="flex min-h-[160px] flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 bg-gray-50 p-5 text-center">

            <div class="mb-3 rounded-full bg-blue-100 p-3">
                <svg class="h-6 w-6 text-blue-600" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M12 16V4m0 0L7 9m5-5l5 5M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3" />
                </svg>
            </div>

            <p class="text-sm font-medium text-gray-700">
                Upload spare-part documents and pictures
            </p>

            <p class="mt-1 text-xs text-gray-500">
                PDF, DOC, DOCX, JPG, JPEG, PNG, WEBP
            </p>

            <button
                type="button"
                @click="$dispatch('open-part-uploads')"
                class="mt-3 inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Upload files
            </button>

            <p class="mt-2 text-xs text-gray-500">
                {{ $part->attachments->count() }} attachment(s)
            </p>
        </div>

        <p class="mt-2 text-xs text-gray-500">
            Images: maximum 5 MB. PDF and Word documents: maximum 10 MB per file.
        </p>

        {{-- Modal --}}
        @include('parts.partials.attachment-modal')

    </div>

@else

    <div class="flex min-h-[160px] flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 bg-gray-50 p-5 text-center">

        <svg class="mb-2 h-7 w-7 text-gray-400"
            fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                stroke-width="1.8"
                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>

        <p class="text-sm font-medium text-gray-700">
            Save the spare part first
        </p>

        <p class="mt-1 text-xs text-gray-500">
            You can upload documents and pictures after creating the spare part.
        </p>

    </div>

@endif
