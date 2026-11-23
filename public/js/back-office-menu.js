function isPlainClick(event) {
    return event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;
}

function setupDialog(dialog, returnFocus) {
    dialog.querySelector('[data-menu-dialog-close]').addEventListener('click', (event) => {
        if (!isPlainClick(event)) return;

        event.preventDefault();
        dialog.close();
    });

    dialog.addEventListener('close', returnFocus);

    if (dialog.open) {
        dialog.removeAttribute('open');
        dialog.showModal();
    }
}

const createTrigger = document.querySelector('[data-menu-create-open]');
const createDialog = document.querySelector('#menu-create-dialog');
const editDialog = document.querySelector('#menu-edit-dialog');
const editTriggers = [...document.querySelectorAll('[data-menu-edit-open]')];
let editRequest;

if (createTrigger && typeof createDialog?.showModal === 'function') {
    createTrigger.addEventListener('click', (event) => {
        if (!isPlainClick(event)) return;

        event.preventDefault();
        editRequest?.abort();
        createDialog.showModal();
    });

    setupDialog(createDialog, () => createTrigger.focus());
}

if (typeof editDialog?.showModal === 'function') {
    const content = editDialog.querySelector('[data-menu-edit-content]');
    let editTrigger = editTriggers.find((trigger) => trigger.dataset.menuEditOpen === editDialog.dataset.menuEditItem);
    setupDialog(editDialog, () => {
        const preview = content.querySelector('[data-menu-image-preview]');
        if (preview?.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
        content.replaceChildren();
        editTrigger?.focus();
    });

    for (const trigger of editTriggers) {
        trigger.addEventListener('click', async (event) => {
            if (!isPlainClick(event)) return;

            event.preventDefault();
            editRequest?.abort();
            const request = new AbortController();
            editRequest = request;

            const url = new URL(trigger.href);
            url.searchParams.set('modal', '1');

            try {
                const response = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: request.signal,
                });
                if (!response.ok || response.redirected) throw new Error('Unable to load the menu form');

                const html = await response.text();
                if (request.signal.aborted) return;

                content.innerHTML = html;
                setupMenuForms(content);
                editDialog.scrollTop = 0;
                editTrigger = trigger;
                editDialog.showModal();
            } catch {
                if (!request.signal.aborted) window.location.assign(trigger.href);
            }
        });
    }
}

setupMenuForms(document);

function setupMenuForms(root) {
    for (const field of root.querySelectorAll('[data-menu-image]')) {
        const input = field.querySelector('input[type="file"]');
        const preview = field.querySelector('[data-menu-image-preview]');
        const initialImage = preview.getAttribute('src');
        let selectedImage;

        input.addEventListener('change', () => {
            if (selectedImage) URL.revokeObjectURL(selectedImage);

            const file = input.files[0];
            selectedImage = file ? URL.createObjectURL(file) : null;
            preview.src = selectedImage ?? initialImage;
        });
    }

    for (const group of root.querySelectorAll('[data-menu-options]')) {
        const rows = group.querySelector('[data-option-rows]');
        const template = group.querySelector('[data-option-template]');
        const add = group.querySelector('[data-add-option]');
        const field = group.dataset.menuOptions;

        function refreshRows() {
            const current = [...rows.children];
            for (const [index, row] of current.entries()) {
                for (const input of row.querySelectorAll('[data-field]')) {
                    input.name = `${field}[${index}][${input.dataset.field}]`;
                }
                row.querySelector('[data-remove-option]').hidden = false;
            }
            add.disabled = current.length >= Number(group.dataset.limit);
        }

        add.hidden = false;
        refreshRows();

        add.addEventListener('click', () => {
            const row = template.content.firstElementChild.cloneNode(true);
            rows.append(row);
            refreshRows();
            row.querySelector('[data-field="name"]').focus();
        });

        rows.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-remove-option]');
            if (!remove) return;

            const row = remove.closest('[data-option-row]');
            const sibling = row.nextElementSibling ?? row.previousElementSibling;
            row.remove();
            refreshRows();
            (sibling?.querySelector('[data-field="name"]') ?? add).focus();
        });
    }
}
