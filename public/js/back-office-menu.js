const createMenuTrigger = document.querySelector('[data-menu-create-open]');
const createMenuDialog = document.querySelector('#menu-create-dialog');

if (createMenuTrigger && typeof createMenuDialog?.showModal === 'function') {
    createMenuTrigger.addEventListener('click', (event) => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        createMenuDialog.showModal();
    });

    createMenuDialog.querySelector('[data-menu-create-close]').addEventListener('click', (event) => {
        event.preventDefault();
        createMenuDialog.close();
    });

    createMenuDialog.addEventListener('close', () => createMenuTrigger.focus());

    if (createMenuDialog.open) {
        createMenuDialog.removeAttribute('open');
        createMenuDialog.showModal();
    }
}

for (const field of document.querySelectorAll('[data-menu-image]')) {
    const input = field.querySelector('input[type="file"]');
    const preview = field.querySelector('[data-menu-image-preview]');
    const savedImage = preview.getAttribute('src');
    let selectedImage;

    input.addEventListener('change', () => {
        if (selectedImage) URL.revokeObjectURL(selectedImage);

        const file = input.files[0];
        selectedImage = file ? URL.createObjectURL(file) : null;
        const source = selectedImage ?? savedImage;
        preview.hidden = !source;
        if (source) {
            preview.src = source;
        } else {
            preview.removeAttribute('src');
        }
    });
}

for (const group of document.querySelectorAll('[data-menu-options]')) {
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
