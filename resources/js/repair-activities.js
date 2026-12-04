window.repairActivityModal = function (config = {}) {
    return {
        show: false,
        saving: false,

        mode: 'create',

        storeUrl: config.storeUrl,
        defectId: config.defectId,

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

            this.$nextTick(() => {
                this.$el.querySelector(
                    '[name="work_description"]'
                )?.focus();
            });
        },

        closeModal() {
            if (this.saving) return;

            this.show = false;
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
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },

                    credentials: 'same-origin',
                });

                // Laravel validation errors
                if (response.status === 422) {
                    const result = await response.json();

                    this.errors = result.errors || {};

                    return;
                }

                if (!response.ok) {
                    throw new Error('Unable to save repair activity.');
                }

                await refreshRepairActivities(
                    response,
                    this.defectId
                );

                this.show = false;

            } catch (error) {
                console.error(error);

                this.generalError =
                    'Unable to save the repair activity. Please try again.';

            } finally {
                this.saving = false;
            }
        }
    };
};


// Refresh only the affected defect's repair activity section.
async function refreshRepairActivities(response, defectId) {

    if (!response.redirected) {
        throw new Error('Unexpected server response.');
    }

    const html = await response.text();

    const parser = new DOMParser();

    const newDocument = parser.parseFromString(
        html,
        'text/html'
    );

    const selector =
        `[data-repair-activities="${defectId}"]`;

    const currentSection = document.querySelector(selector);
    const updatedSection = newDocument.querySelector(selector);

    if (!currentSection || !updatedSection) {
        throw new Error(
            'Unable to refresh repair activities.'
        );
    }

    currentSection.replaceWith(updatedSection);
}


// AJAX DELETE
document.addEventListener('submit', async function (event) {

    const form = event.target;

    if (!form.matches('.js-repair-delete-form')) {
        return;
    }

    event.preventDefault();

    if (form.dataset.submitting === 'true') {
        return;
    }

    if (!confirm(form.dataset.confirm)) {
        return;
    }

    form.dataset.submitting = 'true';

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

        if (!response.ok) {
            throw new Error('Unable to delete repair activity.');
        }

        await refreshRepairActivities(
            response,
            form.dataset.defectId
        );

    } catch (error) {
        console.error(error);

        alert(
            'Unable to delete repair activity. Please try again.'
        );

        form.dataset.submitting = 'false';
    }

});
