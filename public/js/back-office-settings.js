const shopSettings = document.querySelector('[data-shop-settings]');

if (shopSettings) {
    const form = shopSettings.querySelector('[data-shop-settings-form]');
    const fields = [...form.querySelectorAll('[data-settings-saved]')];
    const save = form.querySelector('[data-settings-save]');
    const saveLabel = save.textContent;
    const state = form.querySelector('[data-settings-state]');
    const progress = shopSettings.querySelector('[data-settings-progress]');
    const empty = shopSettings.querySelector('[data-settings-preview-empty]');
    const contacts = shopSettings.querySelector('[data-settings-preview-contacts]');
    const errorSummary = shopSettings.querySelector('[data-settings-error-summary]');

    function confirmLeave(event) {
        event.preventDefault();
        event.returnValue = '';
    }

    function updateFormState() {
        let dirty = false;
        let hasContacts = false;
        let hasErrors = false;

        for (const field of fields) {
            const value = field.value.trim();
            const preview = shopSettings.querySelector('[data-settings-preview="' + field.name + '"]');
            preview.textContent = value || preview.dataset.emptyName || '';

            if (field.name !== 'name') {
                preview.parentElement.hidden = value === '';
                hasContacts ||= value !== '';
            }

            const fieldError = document.getElementById(field.id + '-error');
            if (fieldError) {
                const showError = value === field.defaultValue.trim();
                const hint = document.getElementById(field.id + '-hint');
                const errorLink = errorSummary.querySelector('[data-settings-error-link="' + field.name + '"]');

                fieldError.hidden = !showError;
                errorLink.hidden = !showError;
                if (hint) hint.hidden = showError;

                field.setAttribute('aria-invalid', String(showError));
                const description = showError ? fieldError : hint;
                if (description) {
                    field.setAttribute('aria-describedby', description.id);
                } else {
                    field.removeAttribute('aria-describedby');
                }

                hasErrors ||= showError;
            }

            dirty ||= value !== field.dataset.settingsSaved.trim();
        }

        empty.hidden = hasContacts;
        contacts.hidden = !hasContacts;
        if (errorSummary) errorSummary.hidden = !hasErrors;
        state.textContent = dirty ? 'มีการแก้ไขที่ยังไม่ได้บันทึก' : '';

        if (dirty) {
            window.addEventListener('beforeunload', confirmLeave);
        } else {
            window.removeEventListener('beforeunload', confirmLeave);
        }
    }

    form.addEventListener('input', updateFormState);
    form.addEventListener('submit', (event) => {
        if (save.disabled) {
            event.preventDefault();
            return;
        }

        window.removeEventListener('beforeunload', confirmLeave);
        form.setAttribute('aria-busy', 'true');
        save.disabled = true;
        save.textContent = 'กำลังบันทึก…';
        progress.textContent = save.textContent;
        state.textContent = '';
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            form.removeAttribute('aria-busy');
            save.disabled = false;
            save.textContent = saveLabel;
            progress.textContent = '';
            updateFormState();
        }
    });

    updateFormState();
    shopSettings.querySelector('[data-settings-feedback]')?.focus();
}
