import Alpine from 'alpinejs';

import * as pdfjsLib from 'pdfjs-dist';
import pdfWorker from 'pdfjs-dist/build/pdf.worker.min.mjs?url';
import './repair-activities';

pdfjsLib.GlobalWorkerOptions.workerSrc = pdfWorker;

window.renderPdfThumbnail = async function (url) {
    if (!url || typeof url !== 'string') {
        throw new Error('Invalid PDF URL: ' + url);
    }

    const pdf = await pdfjsLib.getDocument({
        url: url,
    }).promise;

    const page = await pdf.getPage(1);

    const viewport = page.getViewport({ scale: 0.5 });

    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');

    canvas.width = Math.ceil(viewport.width);
    canvas.height = Math.ceil(viewport.height);

    await page.render({
        canvasContext: context,
        viewport: viewport,
    }).promise;

    return canvas.toDataURL('image/png');
};

window.vehicleAttachmentPreviews = function (existingFiles) {
    return {
        files: existingFiles || [],
        visibleCount: 5,

        get visibleFiles() {
            return this.files.slice(0, this.visibleCount);
        },

        get hasMore() {
            return this.visibleCount < this.files.length;
        },

        loadMore() {
            this.visibleCount = Math.min(
                this.visibleCount + 5,
                this.files.length
            );
        },

        async initialize() {
            for (const file of this.files) {
                await this.loadPreview(file.id);
            }
        },

        async loadPreview(fileId) {
            const index = this.files.findIndex(
                file => file.id === fileId
            );

            if (index === -1) return;

            const file = this.files[index];
            const imageExtensions = ['jpg', 'jpeg', 'png', 'webp'];

            if (imageExtensions.includes(file.extension)) {
                this.files[index] = {
                    ...file,
                    preview: file.url,
                };

                return;
            }

            if (file.extension === 'pdf') {
                try {
                    const preview = await window.renderPdfThumbnail(file.url);

                    const currentIndex = this.files.findIndex(
                        item => item.id === fileId
                    );

                    if (currentIndex !== -1) {
                        this.files[currentIndex] = {
                            ...this.files[currentIndex],
                            preview,
                        };
                    }
                } catch (error) {
                    console.error(
                        `Could not generate PDF preview for ${file.name}:`,
                        error
                    );
                }
            }
        },
    };
};

window.scheduleReplacementForm = function (
    checklistItems = [],
    oldResults = {},
    editResults = {},
    availableParts = [],
    warehouses = []
) {
    const hasEditResults = Object.keys(editResults ?? {}).length > 0;

    const results = {};

    // EDIT: Load saved results, keyed by saved result ID.
    if (hasEditResults) {
        Object.entries(editResults).forEach(([key, result]) => {
            results[String(key)] = {
                id: result.id ?? '',
                item_id: result.item_id ?? '',
                name: result.name ?? '',
                is_completed: Boolean(Number(result.is_completed ?? 0)),
                other: result.other ?? '',

                parts: (result.parts ?? []).map((part, index) => ({
                    id: part.id ?? '',
                    key: part.key ?? `existing-${key}-${index}`,
                    is_customer_part: Boolean(
                        Number(part.is_customer_part ?? 0)
                    ),
                    part_id: String(part.part_id ?? ''),
                    warehouse_id: String(part.warehouse_id ?? ''),
                    part_code: part.part_code ?? '',
                    part_name: part.part_name ?? '',
                    warehouse_name: part.warehouse_name ?? '',
                    quantity: part.quantity ?? '',
                })),
            };
        });
    } else {
        // CREATE: Initialize every checklist item first.
        checklistItems.forEach((item) => {
            const key = String(item.id);

            results[key] = {
                id: '',
                item_id: key,
                name: item.name ?? '',
                is_completed: false,
                other: '',
                parts: [],
            };
        });

        // Restore submitted values after validation errors.
        Object.entries(oldResults ?? {}).forEach(([key, result]) => {
            const resultKey = String(key);

            results[resultKey] = {
                id: result.id ?? '',
                item_id: result.item_id ?? resultKey,
                name: result.name ??
                    results[resultKey]?.name ??
                    '',
                is_completed: Boolean(Number(result.is_completed ?? 0)),
                other: result.other ?? '',

                parts: (result.parts ?? []).map((part, index) => ({
                    id: part.id ?? '',
                    key: part.key ?? `old-${resultKey}-${index}`,
                    is_customer_part: Boolean(
                        Number(part.is_customer_part ?? 0)
                    ),
                    part_id: String(part.part_id ?? ''),
                    warehouse_id: String(part.warehouse_id ?? ''),
                    part_code: part.part_code ?? '',
                    part_name: part.part_name ?? '',
                    warehouse_name: part.warehouse_name ?? '',
                    quantity: part.quantity ?? '',
                })),
            };
        });
    }

    return {
        results,
        checklistItems: [...checklistItems],
        availableParts,
        warehouses,

        partsModalOpen: false,
        selectedResultKey: null,
        partError: '',
        nextPartKey: 1,

        newPart: {
            is_customer_part: false,
            part_id: '',
            warehouse_id: '',
            part_code: '',
            part_name: '',
            quantity: '',
        },

        selectedResult() {
            if (this.selectedResultKey === null) {
                return null;
            }

            return this.results[this.selectedResultKey] ?? null;
        },

        partLabel(part) {
            const code = part.part_code ?? '';
            const name = part.part_name ?? '';

            if (code && name) {
                return `${code} — ${name}`;
            }

            return code || name || 'Unnamed part';
        },

        partSummary(resultKey) {
            const parts = this.results[String(resultKey)]?.parts ?? [];

            if (parts.length === 0) {
                return 'Select spare parts';
            }

            if (parts.length === 1) {
                return this.partLabel(parts[0]);
            }

            return `${parts.length} spare parts selected`;
        },

        openPartsModal(resultKey) {
            resultKey = String(resultKey);

            if (!this.results[resultKey]) {
                console.error('Checklist result not found:', resultKey);
                return;
            }

            this.selectedResultKey = resultKey;
            this.partsModalOpen = true;
            this.resetPartSelection();
        },

        closePartsModal() {
            this.partsModalOpen = false;
            this.selectedResultKey = null;
            this.resetPartSelection();
        },

        resetPartSelection() {
            this.newPart = {
                is_customer_part: false,
                part_id: '',
                warehouse_id: '',
                part_code: '',
                part_name: '',
                quantity: '',
            };

            this.partError = '';
        },

        togglePartSource() {
            this.newPart.part_id = '';
            this.newPart.warehouse_id = '';
            this.newPart.part_code = '';
            this.newPart.part_name = '';

            this.partError = '';
        },

        updateNewCompanyPart() {
            const selectedPart = this.availableParts.find(
                (part) => String(part.id) === String(this.newPart.part_id)
            );

            this.newPart.part_code = selectedPart?.code ?? '';
            this.newPart.part_name = selectedPart?.name ?? '';
        },

        warehouseName(warehouseId) {
            const warehouse = this.warehouses.find(
                (warehouse) => String(warehouse.id) === String(warehouseId)
            );

            return warehouse?.name ?? '';
        },

        addPart() {
            const result = this.selectedResult();

            if (!result) {
                this.partError = 'Please select a checklist item first.';
                return;
            }

            const quantity = Number(this.newPart.quantity);

            if (!Number.isFinite(quantity) || quantity <= 0) {
                this.partError = 'Quantity must be greater than zero.';
                return;
            }

            let partData;

            if (this.newPart.is_customer_part) {
                const code = this.newPart.part_code.trim();
                const name = this.newPart.part_name.trim();

                if (!code || !name) {
                    this.partError =
                        'Enter both the customer part code and name.';
                    return;
                }

                partData = {
                    id: '',
                    key: `new-${this.nextPartKey++}`,
                    is_customer_part: true,
                    part_id: '',
                    warehouse_id: '',
                    part_code: code,
                    part_name: name,
                    warehouse_name: '',
                    quantity: quantity.toFixed(3),
                };
            } else {
                const selectedPart = this.availableParts.find(
                    (part) => String(part.id) === String(this.newPart.part_id)
                );

                const selectedWarehouse = this.warehouses.find(
                    (warehouse) =>
                        String(warehouse.id) ===
                        String(this.newPart.warehouse_id)
                );

                if (!selectedPart) {
                    this.partError = 'Select a valid company part.';
                    return;
                }

                if (!selectedWarehouse) {
                    this.partError = 'Select a warehouse.';
                    return;
                }

                partData = {
                    id: '',
                    key: `new-${this.nextPartKey++}`,
                    is_customer_part: false,
                    part_id: String(selectedPart.id),
                    warehouse_id: String(selectedWarehouse.id),
                    part_code: selectedPart.code ?? '',
                    part_name: selectedPart.name ?? '',
                    warehouse_name: selectedWarehouse.name ?? '',
                    quantity: quantity.toFixed(3),
                };
            }

            result.parts.push(partData);

            this.resetPartSelection();
        },

        removePart(index) {
            const result = this.selectedResult();

            if (!result) {
                return;
            }

            result.parts.splice(index, 1);
        },
    };
};


window.partUploads = function (partId, existingFiles, uploadUrl) {
    return {
        partId,
        uploadUrl,

        open: false,
        dragging: false,
        files: existingFiles || [],
        errors: [],
        requests: {},
        opener: null,

        csrfToken: document.querySelector(
            'meta[name="csrf-token"]'
        )?.content,

        allowedExtensions: [
            'pdf', 'doc', 'docx',
            'jpg', 'jpeg', 'png', 'webp'
        ],

        openModal(event) {
            this.opener = event?.target || document.activeElement;
            this.open = true;

            this.$nextTick(() => {
                this.$refs.closeButton?.focus();
            });
        },

        closeModal() {
            if (this.files.some(file => file.status === 'uploading')) {
                this.showError('Please wait until uploads finish.');
                return;
            }

            this.open = false;

            this.$nextTick(() => this.opener?.focus());
        },

        trapFocus(event) {
            const elements = [
                ...this.$refs.modal.querySelectorAll(
                    'button:not(:disabled), a[href], input:not(:disabled), [tabindex="0"]'
                )
            ].filter(element => element.offsetParent !== null);

            if (!elements.length) return;

            const first = elements[0];
            const last = elements[elements.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },

        handleDrop(event) {
            this.dragging = false;
            this.handleFiles(event.dataTransfer.files);
        },

        handleFiles(selectedFiles) {
            const selected = Array.from(selectedFiles);

            if (selected.length > 10) {
                this.showError('You can select a maximum of 10 files at a time.');
                return;
            }

            selected.forEach(file => {
                const extension = file.name.split('.').pop().toLowerCase();

                if (!this.allowedExtensions.includes(extension)) {
                    this.showError(`${file.name}: unsupported file type.`);
                    return;
                }

                const isImage = ['jpg', 'jpeg', 'png', 'webp'].includes(extension);
                const maxSize = isImage ? 5 * 1024 * 1024 : 10 * 1024 * 1024;

                if (file.size === 0 || file.size > maxSize) {
                    this.showError(
                        `${file.name}: ${file.size === 0
                            ? 'empty files cannot be uploaded.'
                            : `maximum allowed size is ${isImage ? '5 MB' : '10 MB'}.`}`
                    );
                    return;
                }

                const temporaryId = crypto.randomUUID();

                const item = {
                    id: temporaryId,
                    name: file.name,
                    size: file.size,
                    extension,
                    progress: 0,
                    status: 'uploading',
                    url: null,
                    preview: null,
                    deleting: false,
                };

                this.files.push(item);
                this.uploadFile(file, item, temporaryId);
            });
        },

        initializePreviews() {
            this.files.forEach(file => this.loadPreview(file.id));
        },

        async loadPreview(fileId) {
            const file = this.files.find(item => item.id === fileId);

            if (!file?.url) return;

            if (['jpg', 'jpeg', 'png', 'webp'].includes(file.extension)) {
                file.preview = file.url;
                return;
            }

            if (
                file.extension === 'pdf' &&
                typeof window.renderPdfThumbnail === 'function'
            ) {
                try {
                    file.preview = await window.renderPdfThumbnail(file.url);
                } catch (error) {
                    console.error('PDF preview failed:', error);
                }
            }
        },

        uploadFile(file, item, temporaryId) {
            const xhr = new XMLHttpRequest();
            this.requests[temporaryId] = xhr;

            const formData = new FormData();
            formData.append('files[]', file);

            xhr.open('POST', this.uploadUrl);
            xhr.setRequestHeader('X-CSRF-TOKEN', this.csrfToken);
            xhr.setRequestHeader('Accept', 'application/json');

            const updateFile = changes => {
                const index = this.files.findIndex(
                    current => current.id === temporaryId
                );

                if (index !== -1) {
                    this.files[index] = {
                        ...this.files[index],
                        ...changes,
                    };
                }
            };

            xhr.upload.addEventListener('progress', event => {
                if (!event.lengthComputable) return;

                updateFile({
                    progress: Math.round((event.loaded / event.total) * 100),
                });
            });

            xhr.addEventListener('load', () => {
                delete this.requests[temporaryId];

                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        const attachment = response.attachments?.[0];

                        if (!attachment) {
                            throw new Error('Attachment response is missing.');
                        }

                        const index = this.files.findIndex(
                            current => current.id === temporaryId
                        );

                        if (index !== -1) {
                            this.files[index] = {
                                ...this.files[index],
                                id: attachment.id,
                                name: attachment.name,
                                size: attachment.size,
                                extension: attachment.extension,
                                url: attachment.url,
                                progress: 100,
                                status: 'complete',
                            };

                            this.loadPreview(attachment.id);
                        }
                    } catch (error) {
                        this.files = this.files.filter(
                            current => current.id !== temporaryId
                        );

                        this.showError(`Could not process ${file.name}.`);
                    }

                    return;
                }

                this.files = this.files.filter(
                    current => current.id !== temporaryId
                );

                let message = `Failed to upload ${file.name}.`;

                try {
                    const response = JSON.parse(xhr.responseText);
                    const validationErrors = Object.values(
                        response.errors || {}
                    ).flat();

                    message = validationErrors.join(' ') || response.message || message;
                } catch (error) {
                    // Keep default message.
                }

                this.showError(message);
            });

            xhr.addEventListener('error', () => {
                delete this.requests[temporaryId];

                this.files = this.files.filter(
                    current => current.id !== temporaryId
                );

                this.showError(`Network error while uploading ${file.name}.`);
            });

            xhr.addEventListener('abort', () => {
                delete this.requests[temporaryId];
            });

            xhr.addEventListener('timeout', () => {
                delete this.requests[temporaryId];

                this.files = this.files.filter(
                    current => current.id !== temporaryId
                );

                this.showError(`Upload timed out: ${file.name}.`);
            });

            xhr.timeout = 120000;
            xhr.send(formData);
        },

        async removeFile(file) {
            if (file.status === 'uploading') {
                this.requests[file.id]?.abort();

                this.files = this.files.filter(item => item !== file);
                return;
            }

            if (file.status !== 'complete' || file.deleting) return;

            file.deleting = true;

            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 15000);

            try {
                const response = await fetch(
                    `${this.uploadUrl}/${file.id}`,
                    {
                        method: 'DELETE',
                        signal: controller.signal,
                        headers: {
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json',
                        },
                    }
                );

                if (!response.ok) {
                    const result = await response.json().catch(() => ({}));

                    throw new Error(
                        result.message || `Delete failed (${response.status}).`
                    );
                }

                this.files = this.files.filter(
                    item => item.id !== file.id
                );
            } catch (error) {
                this.showError(
                    error.name === 'AbortError'
                        ? `Deleting ${file.name} timed out.`
                        : error.message || `Could not delete ${file.name}.`
                );

                file.deleting = false;
            } finally {
                clearTimeout(timeoutId);
            }
        },

        formatSize(bytes) {
            if (bytes < 1024) return `${bytes} B`;
            if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;

            return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
        },

        showError(message) {
            const id = crypto.randomUUID();

            this.errors.push({ id, message });

            setTimeout(() => this.dismissError(id), 6000);
        },

        dismissError(id) {
            this.errors = this.errors.filter(error => error.id !== id);
        },
    };
};

// Part attachment previews for the show page
window.partAttachmentPreviews = function (existingFiles) {
    return {
        files: existingFiles || [],
        visibleCount: 5,

        get visibleFiles() {
            return this.files.slice(0, this.visibleCount);
        },

        get hasMore() {
            return this.visibleCount < this.files.length;
        },

        initialize() {
            this.files.forEach(file => {
                this.loadPreview(file);
            });
        },

        loadPreview(file) {
            if (!file.url) return;

            const imageExtensions = [
                'jpg', 'jpeg', 'png', 'webp'
            ];

            if (imageExtensions.includes(file.extension?.toLowerCase())) {
                file.preview = file.url;
            }
        },

        loadMore() {
            this.visibleCount = Math.min(
                this.visibleCount + 5,
                this.files.length
            );
        },
    };
};

window.Alpine = Alpine;

Alpine.start();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js')
            .then((registration) => {
                console.log(
                    'Service Worker registered:',
                    registration.scope
                );
            })
            .catch((error) => {
                console.error(
                    'Service Worker registration failed:',
                    error
                );
            });
    });
}