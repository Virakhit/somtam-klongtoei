document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-add-ingredient], [data-remove-ingredient]');
    const editor = button?.closest('[data-recipe-editor]');
    if (!editor) return;

    const lines = editor.querySelector('[data-recipe-lines]');
    const add = editor.querySelector('[data-add-ingredient]');
    const limit = Number(editor.dataset.limit);

    if (button === add) {
        if (lines.children.length >= limit) return;
        const template = editor.querySelector('[data-recipe-template]');
        const content = template.content.cloneNode(true);
        const nextIndex = Number(editor.dataset.nextIndex);
        content.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replace('__index__', String(nextIndex));
        });
        editor.dataset.nextIndex = String(nextIndex + 1);
        lines.append(content);
        add.disabled = lines.children.length >= limit;
        lines.lastElementChild.querySelector('select').focus();
        return;
    }

    const line = button.closest('[data-recipe-line]');
    const neighbor = line.nextElementSibling ?? line.previousElementSibling;
    line.remove();
    add.disabled = lines.children.length >= limit;
    (neighbor?.querySelector('[data-remove-ingredient]') ?? add).focus();
});
