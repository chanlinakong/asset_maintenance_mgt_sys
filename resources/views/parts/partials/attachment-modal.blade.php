
<div
    x-show="open"
    x-cloak
    x-transition.opacity
    class="fixed inset-0 z-[100] flex items-center justify-center bg-blue-100/70 p-3 backdrop-blur-sm sm:p-6"
    aria-modal="true"
    role="dialog"
    aria-labelledby="part-upload-modal-title"
    @click.self="closeModal()"
    @keydown.tab="trapFocus($event)"
>
    <div
        x-ref="modal"
        @click.stop
        class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 sm:px-7">
            <div>
                <h2 id="part-upload-modal-title"
                    class="text-xl font-semibold text-gray-800 sm:text-2xl">
                    Spare part attachments
                </h2>
                <p class="mt-1 text-xs text-gray-500">
                    Upload documents and pictures for this spare part.
                </p>
            </div>

            <button
                type="button"
                x-ref="closeButton"
                @click="closeModal()"
                aria-label="Close modal"
                class="group inline-flex h-9 w-9 items-center justify-center rounded-full text-gray-400 transition hover:bg-red-50 hover:text-red-600"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 6 6 18M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="overflow-y-auto p-5 sm:p-7">

            {{-- Drop zone --}}
            <div
                @dragover.prevent="dragging = true"
                @dragleave.prevent="dragging = false"
                @drop.prevent="handleDrop($event)"
                @click="$refs.fileInput.click()"
                @keydown.enter.prevent="$refs.fileInput.click()"
                @keydown.space.prevent="$refs.fileInput.click()"
                tabindex="0"
                role="button"
                aria-label="Choose files to upload"
                :class="dragging
                    ? 'border-blue-500 bg-blue-50'
                    : 'border-gray-300 bg-gray-50 hover:border-blue-400'"
                class="cursor-pointer rounded-xl border-2 border-dashed px-4 py-9 text-center transition focus:outline-none focus:ring-2 focus:ring-blue-500 sm:py-12"
            >
                <input
                    x-ref="fileInput"
                    type="file"
                    multiple
                    accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp"
                    class="hidden"
                    @change="handleFiles($event.target.files); $event.target.value = ''"
                >

                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center
                rounded-full border-2 border-dashed border-blue-300 bg-blue-50">
                        <svg class="h-8 w-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                                d="M12 16V4m0 0L7 9m5-5l5 5M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3" />
                        </svg>
                </div>

                <p class="text-sm text-gray-700 sm:text-base">
                    Drag and drop files here or
                    <span class="font-semibold text-blue-600 underline">Browse</span>
                </p>

                <p class="mt-2 text-xs text-gray-500">
                    PDF, DOC, DOCX, JPG, JPEG, PNG, WEBP
                </p>

                <p class="mt-1 text-xs text-gray-500">
                    Images: max 5 MB. Documents: max 10 MB.
                </p>
            </div>

            {{-- Errors --}}
            <div class="mt-3 space-y-2" aria-live="polite">
                <template x-for="error in errors" :key="error.id">
                    <div class="flex items-start justify-between gap-3 rounded-lg bg-red-50 px-3 py-2">
                        <p class="text-sm text-red-600" x-text="error.message"></p>

                        <button type="button"
                            @click="dismissError(error.id)"
                            class="shrink-0 text-lg leading-none text-red-400 hover:text-red-700">
                            &times;
                        </button>
                    </div>
                </template>
            </div>

            {{-- Files --}}
            <div class="mt-5 space-y-3">
                <template x-for="file in files" :key="file.id">
                    <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white p-3 shadow-sm">

                        {{-- Preview --}}
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-50">
                            <template x-if="file.preview">
                                <img :src="file.preview" :alt="file.name"
                                    class="h-full w-full object-cover">
                            </template>

                            <template x-if="!file.preview">
                                <div class="flex h-full w-full flex-col items-center justify-center gap-1"
                                    :class="file.extension === 'pdf'
                                        ? 'bg-red-50 text-red-600'
                                        : ['doc', 'docx'].includes(file.extension)
                                            ? 'bg-blue-50 text-blue-600'
                                            : 'bg-gray-100 text-gray-500'">
                                    <span class="text-xs font-bold uppercase"
                                        x-text="file.extension"></span>
                                </div>
                            </template>
                        </div>

                        {{-- Information --}}
                        <div class="min-w-0 flex-1">
                            <template x-if="file.status === 'complete'">
                                <a :href="file.url" target="_blank"
                                    rel="noopener noreferrer"
                                    class="block truncate text-sm font-medium text-gray-700 hover:text-blue-600"
                                    x-text="file.name"></a>
                            </template>

                            <template x-if="file.status !== 'complete'">
                                <p class="truncate text-sm font-medium text-gray-700"
                                    x-text="file.name"></p>
                            </template>

                            <template x-if="file.status === 'uploading'">
                                <div class="mt-2">
                                    <div class="h-1.5 overflow-hidden rounded-full bg-gray-200">
                                        <div class="h-full rounded-full bg-blue-500 transition-all"
                                            :style="`width: ${file.progress}%`"></div>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-400"
                                        x-text="`${file.progress}% uploaded`"></p>
                                </div>
                            </template>

                            <template x-if="file.status === 'complete'">
                                <div class="mt-1 flex items-center gap-2">
                                    <p class="text-xs text-gray-400"
                                        x-text="formatSize(file.size)"></p>
                                    <span class="text-xs text-green-600">Uploaded</span>
                                </div>
                            </template>
                        </div>

                        {{-- Delete --}}
                        <button
                            type="button"
                            @click.stop="removeFile(file)"
                            :disabled="file.deleting"
                            :aria-label="'Delete ' + file.name"
                            class="shrink-0 rounded-xl p-2.5 text-gray-400 transition hover:bg-red-50 hover:text-red-600 disabled:opacity-50"
                        >
                            <template x-if="file.deleting">
                                <span class="text-xs">...</span>
                            </template>
                            <template x-if="!file.deleting">
                                <svg class="h-5 w-5" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor"
                                    stroke-width="1.7" stroke-linecap="round">
                                    <path d="M3 6h18M8 6V4.5A1.5 1.5 0 019.5 3h5A1.5 1.5 0 0116 4.5V6M19 6l-.9 13.1a2 2 0 01-2 1.9H7.9a2 2 0 01-2-1.9L5 6M10 11v6M14 11v6" />
                                </svg>
                            </template>
                        </button>
                    </div>
                </template>
            </div>

            <p x-show="files.length === 0"
                class="py-6 text-center text-sm text-gray-400">
                No attachments uploaded yet.
            </p>
        </div>
    </div>
</div>
