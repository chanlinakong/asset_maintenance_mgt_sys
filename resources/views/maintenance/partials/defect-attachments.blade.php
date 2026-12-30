@php
    $initialDefectAttachments = $repairWork->attachments
        ->map(function ($attachment) use ($maintenance, $visit, $recordDefect, $repairWork) {
            return [
                'id' => $attachment->id,
                'file_name' => $attachment->file_name,
                'url' => asset('storage/' . $attachment->file_path),
                'is_image' => str_starts_with((string) $attachment->file_type, 'image/'),
                'file_size' => (int) ($attachment->file_size ?? 0),
                'attachment_type' => $attachment->attachment_type ?? 'other',
                'created_at' => $attachment->created_at?->format('d M Y, h:i A'),
                'uploader' => $attachment->uploader?->name,
                'delete_url' => route('maintenance.repair-works.attachments.destroy', [
                    'maintenance' => $maintenance->id,
                    'visit' => $visit->id,
                    'recordDefect' => $recordDefect->id,
                    'repairWork' => $repairWork->id,
                    'attachment' => $attachment->id,
                ]),
            ];
        })
        ->values()
        ->all();
@endphp

<div x-data="defectAttachments({
    initialAttachments: @js($initialDefectAttachments),

    canManageRepairActivity: @js((bool) $canManageAttachments),

    uploadUrl: @js(
    route('maintenance.repair-works.attachments.store', [
        'maintenance' => $maintenance->id,
        'visit' => $visit->id,
        'recordDefect' => $recordDefect->id,
        'repairWork' => $repairWork->id,
    ]),
),

    csrf: @js(csrf_token()),
})" class="mt-2">

    {{-- HEADER --}}
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">

        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-semibold text-gray-900">
                    Repair Activity Attachments
                </h3>

                <span
                    class="inline-flex min-w-6 items-center justify-center rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600"
                    x-text="attachments.length">
                </span>
            </div>

            <p class="mt-1 text-xs text-gray-500">
                Photos and documents documenting this specific repair activity.
            </p>
        </div>

        <div class="flex shrink-0 items-center gap-3">

            {{-- OPEN UPLOAD MODAL --}}
            <button type="button" x-show="canManageRepairActivity" x-cloak
                @click="if (canManageRepairActivity) openModal($event)" title="Upload attachment"
                aria-label="Upload attachment"
                class="group inline-flex h-10 w-10 items-center justify-center
                       rounded-full border border-dashed border-indigo-300
                       bg-indigo-50 text-indigo-600
                       transition-all duration-200 ease-out
                       hover:scale-105 hover:border-indigo-500
                       hover:bg-indigo-100 hover:text-indigo-700
                       focus:outline-none active:scale-95">

                <svg class="h-5 w-5 transition-transform duration-200 group-hover:-translate-y-0.5" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">

                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L7 9m5-5 5 5M5 16v3h14v-3" />
                </svg>
            </button>

            {{-- VIEW ONLY --}}
            <span x-show="!canManageRepairActivity" x-cloak
                class="inline-flex items-center gap-1.5 text-xs text-gray-400">

                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">

                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 15v2m-6 4h12a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2H8L6 4H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" />
                </svg>

                View only
            </span>

        </div>
    </div>

    {{-- EMPTY STATE --}}
    <template x-if="attachments.length === 0">
        <div class="mt-4 rounded-lg border border-gray-100 bg-gray-50 px-4 py-8 text-center">

            <svg class="mx-auto h-8 w-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                stroke-width="1.5">

                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" />

                <path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5M8 14h8" />
            </svg>

            <p class="mt-2 text-sm font-medium text-gray-600">
                No attachments for this repair activity
            </p>

            <p class="mt-1 text-xs text-gray-400">
                Upload before, during, and after repair photographs or documents.
            </p>

        </div>
    </template>

    {{-- ATTACHMENT LIST --}}
    <div x-show="attachments.length > 0" x-cloak class="mt-3">

        <div class="space-y-1" :class="showAll ? 'max-h-[420px] overflow-y-auto overscroll-contain pr-2' : ''">

            <template x-for="attachment in visibleAttachments" :key="attachment.id">

                <div
                    class="group flex flex-col gap-3 border-b border-gray-100 py-3 last:border-b-0 sm:flex-row sm:items-center sm:justify-between">

                    {{-- FILE INFORMATION --}}
                    <div class="flex min-w-0 items-center gap-3">

                        {{-- IMAGE THUMBNAIL --}}
                        <template x-if="attachment.is_image">
                            <a :href="attachment.url" target="_blank" rel="noopener noreferrer"
                                class="h-14 w-14 shrink-0 overflow-hidden rounded-lg border border-gray-200">

                                <img :src="attachment.url" :alt="attachment.file_name"
                                    class="h-full w-full object-cover transition group-hover:scale-105">
                            </a>
                        </template>

                        {{-- DOCUMENT ICON --}}
                        <template x-if="!attachment.is_image">
                            <div
                                class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-600">

                                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.5">

                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" />

                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5M8 14h8M8 17h6" />
                                </svg>

                            </div>
                        </template>

                        {{-- DETAILS --}}
                        <div class="min-w-0 flex-1">

                            <a :href="attachment.url" target="_blank" rel="noopener noreferrer"
                                :title="attachment.file_name"
                                class="block truncate text-sm font-medium text-gray-800 hover:text-indigo-600 hover:underline"
                                x-text="attachment.file_name">
                            </a>

                            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500">

                                <span class="rounded-full bg-gray-100 px-2 py-0.5"
                                    x-text="formatType(attachment.attachment_type)">
                                </span>

                                <span x-text="formatSize(attachment.file_size)"></span>

                                <span x-text="attachment.created_at || ''"></span>

                            </div>

                            <p x-show="attachment.uploader" class="mt-1 text-xs text-gray-400"
                                x-text="'Uploaded by ' + (attachment.uploader || '')">
                            </p>

                        </div>
                    </div>

                    {{-- ACTIONS --}}
                    <div class="flex shrink-0 items-center gap-2 pl-[68px] sm:pl-0">

                        {{-- VIEW --}}
                        <a :href="attachment.url" target="_blank" rel="noopener noreferrer" title="View attachment"
                            aria-label="View attachment"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg
                                   text-indigo-600 transition hover:bg-indigo-50 hover:text-indigo-800
                                   focus:outline-none">

                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">

                                <path d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7Z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                        </a>

                        {{-- DELETE --}}
                        <button type="button" x-show="canManageRepairActivity" x-cloak
                            @click="if (canManageRepairActivity) deleteAttachment(attachment)"
                            :disabled="deletingIds.includes(attachment.id)"
                            :title="deletingIds.includes(attachment.id) ? 'Deleting...' : 'Delete attachment'"
                            aria-label="Delete attachment"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg
                                   text-red-600 transition hover:bg-red-50 hover:text-red-700
                                   focus:outline-none disabled:cursor-not-allowed disabled:opacity-50">

                            <svg x-show="!deletingIds.includes(attachment.id)" xmlns="http://www.w3.org/2000/svg"
                                class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">

                                <path d="M3 6h18" />
                                <path d="M8 6V4h8v2" />
                                <path d="m19 6-1 14H6L5 6" />
                                <path d="M10 11v5M14 11v5" />
                            </svg>

                            {{-- LOADING --}}
                            <svg x-show="deletingIds.includes(attachment.id)" x-cloak
                                xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 animate-spin" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2">

                                <circle cx="12" cy="12" r="9" class="opacity-25" />
                                <path d="M21 12a9 9 0 0 0-9-9" stroke-linecap="round" />
                            </svg>

                        </button>

                    </div>
                </div>

            </template>
        </div>

        {{-- SHOW MORE / SHOW LESS --}}
        <div x-show="attachments.length > 5" class="flex justify-center border-t border-gray-100 pt-3">

            <button type="button" @click="showAll = !showAll"
                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900"
                :aria-expanded="showAll.toString()">

                <span x-show="!showAll" x-text="`${attachments.length - 5} remaining`">
                </span>

                <span x-show="showAll">
                    Show less
                </span>

                <svg class="h-4 w-4 transition-transform duration-200" :class="showAll ? 'rotate-180' : ''"
                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">

                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                </svg>

            </button>
        </div>

    </div>

    {{-- UPLOAD MODAL --}}
    <div x-show="open && canManageRepairActivity" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0" @keydown.escape.window="if (open && activeUploads === 0) closeModal()"
        @click.self="closeModal()"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-gray-900/40 p-4 backdrop-blur-sm"
        role="presentation">

        <div x-ref="modal" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-y-2 scale-95 opacity-0"
            x-transition:enter-end="translate-y-0 scale-100 opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-y-0 scale-100 opacity-100"
            x-transition:leave-end="translate-y-2 scale-95 opacity-0" @keydown.tab.prevent="trapFocus($event)"
            role="dialog" aria-modal="true" aria-labelledby="defect-upload-title-{{ $recordDefect->id }}"
            class="w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">

            {{-- MODAL HEADER --}}
            <div class="flex items-start justify-between border-b border-gray-100 px-5 py-4 sm:px-6">

                <div class="flex items-start gap-3">

                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="1.8">

                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 16V4m0 0L7 9m5-5 5 5M5 16v3h14v-3" />
                        </svg>

                    </div>

                    <div>
                        <h3 id="defect-upload-title-{{ $recordDefect->id }}"
                            class="text-sm font-semibold text-gray-900">

                            Upload Repair Activity Attachments
                        </h3>

                        <p class="mt-1 text-xs text-gray-500">
                            Select or drag multiple photos and documents to upload.
                        </p>
                    </div>

                </div>

                <button type="button" x-ref="closeButton" @click="closeModal()" :disabled="activeUploads > 0"
                    aria-label="Close upload dialog"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 disabled:cursor-not-allowed disabled:opacity-40">

                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">

                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>

                </button>

            </div>

            {{-- MODAL BODY --}}
            <div class="space-y-4 px-5 py-5 sm:px-6">

                {{-- ATTACHMENT TYPE --}}
                <div>

                    <label for="defect_attachment_type_{{ $recordDefect->id }}"
                        class="mb-1.5 block text-xs font-medium text-gray-700">

                        Attachment Type
                    </label>

                    <select id="defect_attachment_type_{{ $recordDefect->id }}" x-model="attachmentType"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">

                        <option value="before">Before Repair</option>
                        <option value="during">During Repair</option>
                        <option value="after">After Repair</option>
                        <option value="invoice">Invoice / Receipt</option>
                        <option value="report">Maintenance Report</option>
                        <option value="other">Other</option>

                    </select>

                    <p class="mt-1 text-xs text-gray-400">
                        This category will be applied to every file selected in this upload batch.
                    </p>

                </div>

                {{-- FILE INPUT --}}
                <input x-ref="fileInput" type="file" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" class="hidden"
                    @change="queueFiles($event.target.files); $event.target.value = ''">

                {{-- DROP ZONE --}}
                <div @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
                    @drop.prevent="dragging = false; queueFiles($event.dataTransfer.files)"
                    :class="dragging
                        ?
                        'border-blue-500 bg-blue-50' :
                        'border-gray-300 bg-gray-50 hover:border-gray-400'"
                    class="rounded-xl border-2 border-dashed px-4 py-7 text-center transition-colors sm:py-9">

                    <div
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-600">

                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="1.7">

                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 16V4m0 0L7 9m5-5 5 5M5 16v3h14v-3" />
                        </svg>

                    </div>

                    <p class="mt-3 text-sm font-medium text-gray-800">
                        Drop your files here
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        or choose files from your device
                    </p>

                    <button type="button" @click="$refs.fileInput.click()"
                        class="mt-4 inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-1 focus:ring-blue-200">

                        Browse Files
                    </button>

                    <p class="mt-3 text-xs text-gray-400">
                        JPG, JPEG, PNG, WebP or PDF · Maximum 10 MB per file
                    </p>

                </div>

                {{-- UPLOAD QUEUE --}}
                <div x-show="uploads.length > 0" x-cloak>

                    <div class="mb-2 flex items-center justify-between">

                        <h4 class="text-xs font-semibold text-gray-700">
                            Upload Queue
                        </h4>

                        <span class="text-xs text-gray-500">
                            <span x-text="uploads.length"></span>
                            files
                        </span>

                    </div>

                    <div class="max-h-56 space-y-2 overflow-y-auto pr-1">

                        <template x-for="item in uploads" :key="item.id">

                            <div class="rounded-lg border border-gray-200 bg-white p-3">

                                <div class="flex items-start gap-3">

                                    {{-- FILE ICON --}}
                                    <div
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-500">

                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                            stroke="currentColor" stroke-width="1.6">

                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" />

                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5" />
                                        </svg>

                                    </div>

                                    {{-- FILE DETAILS --}}
                                    <div class="min-w-0 flex-1">

                                        <p class="truncate text-xs font-medium text-gray-800" x-text="item.name"
                                            :title="item.name">
                                        </p>

                                        <div
                                            class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500">

                                            <span x-text="formatSize(item.size)"></span>

                                            <span
                                                :class="{
                                                    'text-blue-600': item.status === 'uploading',
                                                    'text-green-600': item.status === 'complete',
                                                    'text-red-600': item.status === 'failed'
                                                }"
                                                x-text="statusLabel(item)">
                                            </span>

                                        </div>

                                        {{-- PROGRESS --}}
                                        <div x-show="item.status === 'uploading' || item.status === 'complete'"
                                            class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100">

                                            <div class="h-full rounded-full transition-all duration-200"
                                                :class="item.status === 'complete' ? 'bg-green-500' : 'bg-blue-500'"
                                                :style="`width: ${item.progress}%`">
                                            </div>

                                        </div>

                                        {{-- ERROR --}}
                                        <p x-show="item.error" class="mt-1 text-xs text-red-600" x-text="item.error">
                                        </p>

                                    </div>

                                    {{-- REMOVE QUEUE ITEM --}}
                                    <button x-show="item.status !== 'uploading'" type="button"
                                        @click="removeUpload(item.id)" aria-label="Remove file from upload queue"
                                        class="shrink-0 rounded-md p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700">

                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                            stroke="currentColor" stroke-width="2">

                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6 18 18 6M6 6l12 12" />
                                        </svg>

                                    </button>

                                </div>
                            </div>

                        </template>

                    </div>
                </div>

                {{-- ACTIVE UPLOAD NOTICE --}}
                <p x-show="activeUploads > 0" class="flex items-center gap-2 text-xs text-blue-600">

                    <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">

                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                            stroke-width="3" fill="none" />

                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z" />
                    </svg>

                    Uploading files. Please keep this window open.
                </p>

            </div>
        </div>
    </div>

</div>

@once
    <script>
        window.defectAttachments = function(config) {
            return {
                attachments: config.initialAttachments || [],
                canManageRepairActivity: config.canManageRepairActivity === true,

                uploadUrl: config.uploadUrl,
                csrf: config.csrf,

                open: false,
                dragging: false,
                showAll: false,
                attachmentType: 'other',

                uploads: [],
                activeUploads: 0,
                deletingIds: [],

                nextUploadId: 0,
                opener: null,

                closeTimer: null,

                get visibleAttachments() {
                    return this.showAll ?
                        this.attachments :
                        this.attachments.slice(0, 5);
                },

                updateUpload(id, changes) {
                    const index = this.uploads.findIndex(
                        upload => upload.id === id
                    );

                    if (index === -1) return;

                    this.uploads[index] = {
                        ...this.uploads[index],
                        ...changes,
                    };
                },

                openModal(event) {
                    if (!this.$root || !this.$root.closest('[x-data]')) {
                        return;
                    }

                    if (this.closeTimer) {
                        clearTimeout(this.closeTimer);
                        this.closeTimer = null;
                    }

                    this.opener = event.currentTarget;
                    this.open = true;

                    this.$nextTick(() => {
                        this.$refs.closeButton?.focus();
                    });
                },

                closeModal() {
                    if (this.activeUploads > 0 || !this.open) {
                        return;
                    }

                    this.open = false;
                    this.dragging = false;

                    this.closeTimer = setTimeout(() => {
                        this.uploads = [];

                        this.$nextTick(() => {
                            this.opener?.focus();
                            this.opener = null;
                        });

                        this.closeTimer = null;
                    }, 220);
                },

                trapFocus(event) {
                    const focusable = this.$refs.modal.querySelectorAll(
                        'button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])'
                    );

                    if (!focusable.length) {
                        return;
                    }

                    const first = focusable[0];
                    const last = focusable[focusable.length - 1];

                    if (event.shiftKey && document.activeElement === first) {
                        last.focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        first.focus();
                    }
                },

                queueFiles(fileList) {
                    if (!this.$root) return;

                    const files = Array.from(fileList || []);

                    files.forEach(file => {
                        const id = ++this.nextUploadId;

                        const item = {
                            id,
                            name: file.name,
                            size: file.size,
                            progress: 0,
                            status: 'pending',
                            error: null,
                        };

                        this.uploads.push(item);

                        const extension = file.name
                            .split('.')
                            .pop()
                            .toLowerCase();

                        const allowedExtensions = [
                            'jpg',
                            'jpeg',
                            'png',
                            'webp',
                            'pdf',
                        ];

                        if (!allowedExtensions.includes(extension)) {
                            this.updateUpload(id, {
                                status: 'failed',
                                error: 'This file type is not allowed.',
                            });

                            return;
                        }

                        if (file.size > 10 * 1024 * 1024) {
                            this.updateUpload(id, {
                                status: 'failed',
                                error: 'The file must not exceed 10 MB.',
                            });

                            return;
                        }

                        if (file.size === 0) {
                            this.updateUpload(id, {
                                status: 'failed',
                                error: 'This file is empty.',
                            });

                            return;
                        }

                        this.uploadFile(file, item);
                    });
                },

                uploadFile(file, item) {
                    const xhr = new XMLHttpRequest();
                    const formData = new FormData();

                    let finished = false;

                    this.updateUpload(item.id, {
                        status: 'uploading',
                    });

                    this.activeUploads++;

                    formData.append('file', file);
                    formData.append('attachment_type', this.attachmentType);

                    const finish = () => {
                        if (finished) return;

                        finished = true;

                        this.activeUploads = Math.max(
                            0,
                            this.activeUploads - 1
                        );
                    };

                    xhr.open('POST', this.uploadUrl, true);

                    xhr.setRequestHeader('X-CSRF-TOKEN', this.csrf);
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.setRequestHeader(
                        'X-Requested-With',
                        'XMLHttpRequest'
                    );

                    xhr.timeout = 120000;

                    xhr.upload.addEventListener('progress', (event) => {
                        if (!event.lengthComputable) return;

                        const progress = Math.round(
                            (event.loaded / event.total) *
                            100
                        );

                        this.updateUpload(item.id, {
                            progress,
                            status: 'uploading',
                        });
                    });

                    xhr.onload = () => {
                        finish();

                        let response = {};

                        try {
                            response = JSON.parse(xhr.responseText);
                        } catch (error) {
                            response = {};
                        }

                        if (
                            xhr.status >= 200 &&
                            xhr.status < 300 &&
                            response.attachment
                        ) {
                            this.updateUpload(item.id, {
                                status: 'complete',
                                progress: 100,
                                error: null,
                            });

                            this.attachments.unshift(response.attachment);
                            this.showAll = false;

                            return;
                        }

                        this.updateUpload(item.id, {
                            status: 'failed',
                            progress: 0,
                        });

                        let errorMessage = 'Upload failed. Please try again.';

                        if (xhr.status === 422) {
                            errorMessage =
                                response.errors?.file?.[0] ||
                                response.errors?.attachment_type?.[0] ||
                                response.message ||
                                'The selected file could not be validated.';
                        } else if (xhr.status === 419) {
                            errorMessage =
                                'Your session has expired. Refresh the page and try again.';
                        } else if (xhr.status === 413) {
                            errorMessage =
                                'The uploaded file is too large for the server.';
                        } else if (xhr.status === 403) {
                            errorMessage =
                                response.message ||
                                'This defect is read-only. Attachments cannot be modified.';
                        } else {
                            errorMessage =
                                response.message ||
                                'Upload failed. Please try again.';
                        }

                        this.updateUpload(item.id, {
                            error: errorMessage,
                        });
                    };

                    xhr.onerror = () => {
                        finish();

                        this.updateUpload(item.id, {
                            status: 'failed',
                            progress: 0,
                            error: 'Network error. Please check your connection.',
                        });
                    };

                    xhr.ontimeout = () => {
                        finish();

                        this.updateUpload(item.id, {
                            status: 'failed',
                            progress: 0,
                            error: 'Upload timed out. Please try again.',
                        });
                    };

                    xhr.onabort = () => {
                        finish();

                        this.updateUpload(item.id, {
                            status: 'failed',
                            progress: 0,
                            error: 'Upload was cancelled.',
                        });
                    };

                    xhr.send(formData);
                },

                removeUpload(id) {
                    this.uploads = this.uploads.filter(
                        item => item.id !== id
                    );
                },

                async deleteAttachment(attachment) {
                    if (!confirm(
                            'Are you sure you want to delete this attachment?'
                        )) {
                        return;
                    }

                    this.deletingIds.push(attachment.id);

                    try {
                        const response = await fetch(
                            attachment.delete_url, {
                                method: 'DELETE',
                                headers: {
                                    'X-CSRF-TOKEN': this.csrf,
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                            }
                        );

                        const result = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            throw new Error(
                                result.message || 'Unable to delete attachment.'
                            );
                        }

                        this.attachments = this.attachments.filter(
                            item => item.id !== attachment.id
                        );

                        if (this.attachments.length <= 5) {
                            this.showAll = false;
                        }

                    } catch (error) {
                        alert(
                            error.message ||
                            'An error occurred while deleting the attachment.'
                        );
                    } finally {
                        this.deletingIds = this.deletingIds.filter(
                            id => id !== attachment.id
                        );
                    }
                },

                formatSize(bytes) {
                    bytes = Number(bytes || 0);

                    if (bytes < 1024) {
                        return bytes + ' B';
                    }

                    if (bytes < 1024 * 1024) {
                        return (bytes / 1024).toFixed(1) + ' KB';
                    }

                    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
                },

                formatType(type) {
                    return String(type || 'other')
                        .replaceAll('_', ' ')
                        .replace(/\b\w/g, char => char.toUpperCase());
                },

                statusLabel(item) {
                    if (item.status === 'uploading') {
                        return `Uploading ${item.progress}%`;
                    }

                    if (item.status === 'complete') {
                        return 'Uploaded successfully';
                    }

                    if (item.status === 'failed') {
                        return 'Upload failed';
                    }

                    return 'Waiting';
                },
            };
        };
    </script>
@endonce
