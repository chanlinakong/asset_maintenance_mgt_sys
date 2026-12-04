/**
 * Repair activity modal
 */
document.addEventListener('alpine:init', () => {
    Alpine.data('repairActivityModal', (config = {}) => ({
        show: false,
        saving: false,

        mode: 'create',

        storeUrl: config.storeUrl,
        visitId: Number(config.visitId),
        defectId: Number(config.defectId),

        updateUrl: null,

        description: '',
        remarks: '',

        errors: {},
        generalError: '',

        openModal(data = {}) {
            this.mode = data.mode || 'create';

            this.description = data.description || '';
            this.remarks = data.remarks || '';

            this.updateUrl = data.updateUrl || null;

            this.errors = {};
            this.generalError = '';

            this.show = true;

            document.body.classList.add('overflow-hidden');
        },

        closeModal() {
            if (this.saving) return;

            this.show = false;

            document.body.classList.remove('overflow-hidden');

            this.description = '';
            this.remarks = '';
            this.updateUrl = null;

            this.errors = {};
            this.generalError = '';
        },

        async submitModal(event) {
            if (this.saving) return;

            const form = event.target;

            this.saving = true;
            this.errors = {};
            this.generalError = '';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                const result = await response.json().catch(() => ({}));

                if (response.status === 422) {
                    this.errors = result.errors || {};
                    this.generalError =
                        result.message || 'Please check the information you entered.';
                    return;
                }

                if (!response.ok) {
                    throw new Error(
                        result.message || 'Unable to save the repair activity.'
                    );
                }

                await refreshRepairActivities(
                    this.visitId,
                    this.defectId
                );

                this.show = false;
                document.body.classList.remove('overflow-hidden');

                this.description = '';
                this.remarks = '';
                this.updateUrl = null;

            } catch (error) {
                console.error('Save repair activity error:', error);

                this.generalError =
                    error.message || 'Something went wrong. Please try again.';
            } finally {
                this.saving = false;
            }
        },
    }));
});


/**
 * Refresh one repair-activities section only.
 *
 * The composite key prevents updating the wrong visit
 * when the same defect appears in multiple visits.
 */
async function refreshRepairActivities(visitId, defectId) {
    const sectionKey = `${visitId}-${defectId}`;

    const selector = `[data-repair-activities="${sectionKey}"]`;

    const currentSection = document.querySelector(selector);

    if (!currentSection) {
        throw new Error('The current repair activities section was not found.');
    }

    const response = await fetch(window.location.href, {
        method: 'GET',
        headers: {
            'Accept': 'text/html',
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        cache: 'no-store',
    });

    if (!response.ok) {
        throw new Error('Unable to retrieve the updated repair activities.');
    }

    const html = await response.text();

    const newDocument = new DOMParser().parseFromString(
        html,
        'text/html'
    );

    const updatedSection = newDocument.querySelector(selector);

    if (!updatedSection) {
        throw new Error('The updated repair activities section was not found.');
    }

    /*
     * Replace only the matching section.
     * Alpine will initialize the newly inserted elements.
     */
    currentSection.replaceWith(updatedSection);
}


/**
 * Delete repair activity using AJAX.
 *
 * This handler is delegated so it continues working
 * after a repair-activities section is replaced.
 */
document.addEventListener('submit', async function (event) {
    const form = event.target.closest('.js-repair-delete-form');

    if (!form) return;

    event.preventDefault();

    if (form.dataset.submitting === 'true') return;

    if (!confirm('Are you sure you want to delete this repair activity?')) {
        return;
    }

    const visitId = Number(form.dataset.visitId);
    const defectId = Number(form.dataset.defectId);

    const submitButton = form.querySelector('[type="submit"]');

    form.dataset.submitting = 'true';

    if (submitButton) {
        submitButton.disabled = true;
    }

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });

        const result = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(
                result.message || 'Unable to delete the repair activity.'
            );
        }

        await refreshRepairActivities(visitId, defectId);

        window.dispatchEvent(new CustomEvent('repair-activity-deleted', {
            detail: {
                visitId,
                defectId,
                message: result.message || 'Repair activity deleted successfully.',
            }
        }));

    } catch (error) {
        console.error('Delete repair activity error:', error);

        alert(error.message || 'Unable to delete the repair activity.');

        form.dataset.submitting = 'false';

        if (submitButton) {
            submitButton.disabled = false;
        }
    }
});