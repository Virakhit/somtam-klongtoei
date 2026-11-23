const recipeForm = document.querySelector('[data-recipe-form]');

if (recipeForm) {
    const lines = recipeForm.querySelector('[data-recipe-lines]');
    const template = recipeForm.querySelector('[data-recipe-template]');
    const add = recipeForm.querySelector('[data-add-ingredient]');
    let nextIndex = lines.children.length;

    function updateAddButton() {
        add.disabled = lines.children.length >= 50;
    }

    add.addEventListener('click', () => {
        const content = template.content.cloneNode(true);
        content.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replace('__index__', String(nextIndex));
        });
        nextIndex++;
        lines.append(content);
        lines.lastElementChild.querySelector('select').focus();
        updateAddButton();
    });

    lines.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-remove-ingredient]');
        if (!remove) return;

        const line = remove.closest('[data-recipe-line]');
        const neighbor = line.nextElementSibling ?? line.previousElementSibling;
        line.remove();
        updateAddButton();
        (neighbor?.querySelector('[data-remove-ingredient]') ?? add).focus();
    });

    updateAddButton();
}
