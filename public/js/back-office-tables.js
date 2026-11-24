const addTableDialog = document.querySelector('[data-add-table-drawer]');
const addTableTrigger = document.querySelector('[data-add-table-open]');
const openTableDialog = document.querySelector('[data-open-table-dialog]');

function hasModal(dialog) {
    return dialog instanceof HTMLDialogElement && typeof dialog.showModal === 'function';
}

if (hasModal(addTableDialog) && addTableTrigger) {
    addTableTrigger.addEventListener('click', (event) => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        addTableDialog.showModal();
    });

    addTableDialog.querySelector('[data-add-table-close]').addEventListener('click', (event) => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        if (!addTableDialog.querySelector('[data-table-post]').hasAttribute('data-submitting')) addTableDialog.close();
    });

    addTableDialog.addEventListener('close', () => addTableTrigger.focus());

    if (addTableDialog.open) {
        addTableDialog.removeAttribute('open');
        addTableDialog.showModal();
    }
}

if (hasModal(openTableDialog)) {
    const confirmationForm = openTableDialog.querySelector('[data-table-post]');
    const tableName = openTableDialog.querySelector('[data-open-table-name]');
    let openTableTrigger;

    for (const form of document.querySelectorAll('[data-open-table]')) {
        const button = form.querySelector('button[type="submit"]');
        button.setAttribute('aria-haspopup', 'dialog');

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            openTableTrigger = event.submitter || button;
            confirmationForm.action = form.action;
            tableName.textContent = form.dataset.tableName;
            openTableDialog.showModal();
        });
    }

    openTableDialog.querySelector('[data-open-table-close]').addEventListener('click', () => {
        if (!confirmationForm.hasAttribute('data-submitting')) openTableDialog.close();
    });

    openTableDialog.addEventListener('close', () => openTableTrigger?.focus());
}

for (const form of document.querySelectorAll('[data-table-post]')) {
    const dialog = form.closest('dialog');
    const feedback = form.querySelector('[data-table-feedback]');
    const actions = form.querySelectorAll('.table-entry-dialog__actions .table-action');

    form.addEventListener('submit', (event) => {
        if (form.hasAttribute('data-submitting')) {
            event.preventDefault();
            return;
        }

        form.setAttribute('data-submitting', '');
        feedback.textContent = form.dataset.pendingLabel;
        for (const action of actions) action.setAttribute('aria-disabled', 'true');
    });

    dialog.addEventListener('cancel', (event) => {
        if (form.hasAttribute('data-submitting')) event.preventDefault();
    });

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted || !form.hasAttribute('data-submitting')) return;

        form.removeAttribute('data-submitting');
        feedback.textContent = '';
        for (const action of actions) action.removeAttribute('aria-disabled');
        if (dialog.open) dialog.close();
    });
}
