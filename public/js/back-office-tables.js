const addTableDrawer = document.querySelector('[data-add-table-drawer]');
const addTableTrigger = document.querySelector('[data-add-table-open]');

if (addTableTrigger && addTableDrawer instanceof HTMLDialogElement && typeof addTableDrawer.showModal === 'function') {
    addTableTrigger.addEventListener('click', (event) => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        addTableDrawer.showModal();
    });

    for (const link of addTableDrawer.querySelectorAll('[data-add-table-close]')) {
        link.addEventListener('click', (event) => {
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

            event.preventDefault();
            addTableDrawer.close();
        });
    }

    addTableDrawer.addEventListener('close', () => addTableTrigger.focus());

    if (addTableDrawer.open) {
        addTableDrawer.removeAttribute('open');
        addTableDrawer.showModal();
    }
}
