(() => {
    const initialDrafts = new WeakMap();
    const list = document.querySelector('[data-menu-list]');
    const createTrigger = document.querySelector('[data-menu-create-open]');
    const createDialog = document.querySelector('#menu-create-dialog');
    const editDialog = document.querySelector('#menu-edit-dialog');
    const editContent = editDialog?.querySelector('[data-menu-edit-content]');
    let editRequest;
    let editItem = editDialog?.dataset.menuEditItem;

    setupForms(document);
    if (list) setupSearch(list);
    document.addEventListener('error', (event) => {
        if (event.target instanceof HTMLImageElement) usePhotoFallback(event.target);
    }, true);
    for (const image of document.querySelectorAll('[data-menu-image-fallback]')) {
        if (image.complete && !image.naturalWidth) usePhotoFallback(image);
    }

    for (const dialog of [createDialog, editDialog].filter(Boolean)) {
        if (typeof dialog.showModal !== 'function') continue;
        dialog.addEventListener('cancel', (event) => {
            if (!confirmLeave(dialog.querySelector('[data-menu-editor]'))) event.preventDefault();
        });
        dialog.addEventListener('close', () => {
            const trigger = dialog === editDialog ? findEditTrigger(editItem) : createTrigger;
            if (dialog === editDialog) {
                editRequest?.abort();
                discardPreviews(editContent);
                editContent.replaceChildren();
            } else {
                resetCreate(dialog);
            }
            (trigger ?? document.querySelector('#menu-search:not([hidden])') ?? document.querySelector('#menu-page-title'))?.focus();
        });
        if (dialog.open) {
            dialog.removeAttribute('open');
            dialog.showModal();
            dialog.querySelector('[data-menu-error-summary]')?.focus();
        }
    }

    if (!document.querySelector('dialog[open]')) document.querySelector('[data-menu-error-summary]')?.focus();

    document.addEventListener('click', (event) => {
        const target = event.target;
        const trigger = target.closest('[data-menu-create-open], [data-menu-edit-open]');
        if (trigger && plainClick(event)) {
            const dialog = trigger === createTrigger ? createDialog : editDialog;
            if (typeof dialog?.showModal !== 'function') return;
            event.preventDefault();
            if (dialog === editDialog) openEdit(trigger);
            else dialog.showModal();
            return;
        }

        const close = target.closest('[data-menu-dialog-close]');
        const dialog = close?.closest('dialog');
        if (dialog?.open && typeof dialog.close === 'function' && plainClick(event)) {
            event.preventDefault();
            if (confirmLeave(dialog.querySelector('[data-menu-editor]'))) dialog.close();
            return;
        }

        const jump = target.closest('[data-menu-error-link]');
        if (jump && plainClick(event)) {
            const heading = document.getElementById(jump.hash.slice(1));
            const disclosure = heading?.closest('[data-menu-optional]');
            if (disclosure) disclosure.open = true;
            const destination = recipeField(disclosure, jump.dataset.menuErrorKey) ?? heading;
            if (destination) {
                event.preventDefault();
                destination.focus();
                destination.scrollIntoView({ block: 'nearest' });
            }
            return;
        }

        const leave = target.closest('[data-menu-leave]');
        if (leave && plainClick(event)) {
            const scope = leave.closest('dialog') ?? document;
            if (!confirmLeave(scope.querySelector('[data-menu-editor]'))) event.preventDefault();
        }
    });

    document.addEventListener('invalid', (event) => {
        const disclosure = event.target.closest('[data-menu-optional]');
        if (disclosure) disclosure.open = true;
    }, true);

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form.matches('[data-menu-pending]')) return;
        if (form.dataset.pending === 'true') {
            event.preventDefault();
            return;
        }
        const button = event.submitter ?? form.querySelector('button[type="submit"]');
        if (!button) return;
        form.dataset.pending = 'true';
        form.setAttribute('aria-busy', 'true');
        button.dataset.pendingLabel = button.textContent;
        button.textContent = form.matches('[data-menu-editor]') ? 'กำลังบันทึก…' : 'กำลังอัปเดต…';
        button.setAttribute('aria-disabled', 'true');
    });

    window.addEventListener('pageshow', () => {
        for (const button of document.querySelectorAll('[data-pending-label]')) {
            button.textContent = button.dataset.pendingLabel;
            button.removeAttribute('aria-disabled');
            delete button.dataset.pendingLabel;
            delete button.form.dataset.pending;
            button.form.removeAttribute('aria-busy');
        }
    });

    function plainClick(event) {
        return event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;
    }

    function findEditTrigger(id) {
        return [...document.querySelectorAll('[data-menu-edit-open]')].find((link) => link.dataset.menuEditOpen === id);
    }

    async function openEdit(trigger) {
        editRequest?.abort();
        const request = new AbortController();
        editRequest = request;
        editItem = trigger.dataset.menuEditOpen;
        const fullForm = editDialog.querySelector('[data-menu-full-edit]');
        fullForm.href = trigger.href;
        fullForm.hidden = false;
        const loading = editDialog.querySelector('[data-menu-edit-loading]');
        editContent.replaceChildren(loading.content.cloneNode(true));
        editContent.scrollTop = 0;
        editDialog.showModal();

        const url = new URL(trigger.href);
        url.searchParams.set('modal', '1');
        try {
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: request.signal });
            if (!response.ok || response.redirected) throw new Error('Menu form unavailable');
            const html = await response.text();
            if (request.signal.aborted || !editDialog.open) return;
            editContent.innerHTML = html;
            setupForms(editContent);
            if (editDialog.contains(document.activeElement)) editContent.querySelector('input[name="name"]')?.focus();
        } catch {
            if (request.signal.aborted || !editDialog.open) return;
            const unavailable = editDialog.querySelector('[data-menu-edit-unavailable]');
            editContent.replaceChildren(unavailable.content.cloneNode(true));
            const fallback = editContent.querySelector('[data-menu-edit-fallback]');
            fallback.href = trigger.href;
            fallback.focus();
        }
    }

    function draft(form) {
        return JSON.stringify([...new FormData(form)].map(([name, value]) => [name, typeof value === 'string'
            ? value
            : [value.name, value.size, value.name ? value.lastModified : 0]]));
    }

    function confirmLeave(form) {
        if (!form) return true;
        if (form.dataset.pending === 'true') return false;
        return (!form.hasAttribute('data-menu-restored-draft') && initialDrafts.get(form) === draft(form))
            || window.confirm('ออกจากฟอร์มโดยไม่บันทึกการเปลี่ยนแปลงหรือไม่?');
    }

    function discardPreviews(root) {
        for (const image of root.querySelectorAll('[data-menu-image-preview]')) {
            if (image.src.startsWith('blob:')) URL.revokeObjectURL(image.src);
        }
    }

    function usePhotoFallback(image) {
        const fallback = image.dataset.menuImageFallback;
        if (fallback && new URL(fallback, document.baseURI).href !== image.src) image.src = fallback;
    }

    function resetCreate(dialog) {
        const form = dialog.querySelector('[data-menu-editor]');
        discardPreviews(form);
        form.reset();
        form.querySelectorAll('[data-option-row], .menu-field-error, .inventory-field-error, [data-recipe-line]:not(:first-child)').forEach((node) => node.remove());
        for (const select of form.querySelectorAll('[data-recipe-line] select')) select.value = '';
        form.querySelectorAll('input:not([type="hidden"]), textarea').forEach((field) => { field.value = ''; });
        form.querySelectorAll('[aria-invalid]').forEach((field) => field.removeAttribute('aria-invalid'));
        form.querySelectorAll('[aria-describedby]').forEach((field) => {
            const ids = field.getAttribute('aria-describedby').split(' ').filter((id) => document.getElementById(id));
            if (ids.length) field.setAttribute('aria-describedby', ids.join(' '));
            else field.removeAttribute('aria-describedby');
        });
        const preview = form.querySelector('[data-menu-image-preview]');
        preview.src = preview.dataset.menuImageOriginal;
        form.querySelector('[data-menu-file-name]').hidden = true;
        form.querySelector('[data-menu-image-reselect]')?.remove();
        for (const disclosure of form.querySelectorAll('[data-menu-optional]')) disclosure.open = false;
        form.removeAttribute('data-menu-restored-draft');
        form.querySelectorAll('[data-add-option], [data-add-ingredient]').forEach((button) => { button.disabled = false; });
        dialog.querySelector('[data-menu-error-summary]')?.remove();
        initialDrafts.set(form, draft(form));
    }

    function setupForms(root) {
        for (const field of root.querySelectorAll('[data-menu-image]')) {
            const input = field.querySelector('input[type="file"]');
            const preview = field.querySelector('[data-menu-image-preview]');
            const name = field.querySelector('[data-menu-file-name]');
            const initial = preview.getAttribute('src');
            preview.dataset.menuImageOriginal = initial;
            input.addEventListener('change', () => {
                discardPreviews(field);
                const file = input.files[0];
                name.hidden = !file;
                name.textContent = file?.name ?? '';
                preview.src = file && ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) && file.size <= 2097152
                    ? URL.createObjectURL(file)
                    : initial;
            });
        }

        for (const group of root.querySelectorAll('[data-menu-options]')) setupOptionGroup(group);
        for (const form of root.querySelectorAll('[data-menu-editor]')) {
            const recipe = form.querySelector('[data-recipe-editor]');
            if (recipe) {
                for (const part of [recipe, recipe.querySelector('[data-recipe-template]').content]) {
                    for (const element of part.querySelectorAll('[id], [for], [aria-describedby]')) {
                        for (const attr of ['id', 'for', 'aria-describedby']) {
                            const value = element.getAttribute(attr);
                            if (value?.startsWith('inv-line-')) element.setAttribute(attr, `${form.dataset.menuEditor}-${value}`);
                        }
                    }
                }
            }
            initialDrafts.set(form, draft(form));
        }
    }

    function recipeField(section, key) {
        const match = /^lines\.(\d+)\.(ingredient_id|quantity)$/.exec(key ?? '');
        return match ? section?.querySelector(`[name="lines[${match[1]}][${match[2]}]"]`) : null;
    }

    function setupOptionGroup(group) {
        const rows = group.querySelector('[data-option-rows]');
        const template = group.querySelector('[data-option-template]');
        const add = group.querySelector('[data-add-option]');
        const field = group.dataset.menuOptions;

        function refreshRows() {
            for (const [index, row] of [...rows.children].entries()) {
                for (const input of row.querySelectorAll('[data-field]')) {
                    // Existing IDs stay stable so validation links still find the same field after a row is removed.
                    input.name = `${field}[${index}][${input.dataset.field}]`;
                    if (!input.id && input.type !== 'hidden') input.id = `${group.dataset.formId}-${field}-new-${nextId++}`;
                }
                row.querySelector('[data-remove-option]').hidden = false;
            }
            add.disabled = rows.children.length >= Number(group.dataset.limit);
        }

        let nextId = 0;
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

    function setupSearch(panel) {
        const controls = panel.querySelector('[data-menu-search-controls]');
        if (!controls) return;

        const input = controls.querySelector('[data-menu-search]');
        const category = controls.querySelector('[data-menu-category]');
        const clear = controls.querySelector('[data-menu-clear]');
        const rows = panel.querySelector('[data-menu-rows]');
        const content = panel.querySelector('[data-menu-list-content]');
        const results = panel.querySelector('[data-menu-results]');
        const pagination = panel.querySelector('[data-menu-pagination]');
        const empty = panel.querySelector('[data-menu-search-empty]');
        const activeUrl = new URL(window.location.href);
        const currentPage = Number(panel.dataset.currentPage);
        const lastPage = Number(panel.dataset.lastPage);
        const original = [...rows.querySelectorAll('[data-menu-row]')];
        const allLabel = category.options[0].text;
        let listing;
        let revision = 0;

        input.value = activeUrl.searchParams.get('q') ?? '';
        populateCategories(original, activeUrl.searchParams.get('category') ?? '');
        controls.hidden = false;
        if (input.value || category.value) refresh();

        input.addEventListener('input', refresh);
        category.addEventListener('change', refresh);
        category.addEventListener('focus', async () => {
            try {
                populateCategories(await loadRows(), category.value);
            } catch {
                results.textContent = 'โหลดหมวดจากหน้าอื่นไม่สำเร็จ ลองเปิดตัวกรองอีกครั้ง';
            }
        });
        for (const button of [clear, empty.querySelector('[data-menu-reset]')]) {
            button.addEventListener('click', () => {
                input.value = '';
                category.value = '';
                refresh();
                input.focus();
            });
        }

        function updateUrl(query, selected) {
            function setParams(url) {
                for (const [name, value] of [['q', query], ['category', selected]]) {
                    if (value) url.searchParams.set(name, value);
                    else url.searchParams.delete(name);
                }
                return url;
            }
            history.replaceState(history.state, '', setParams(activeUrl));
            for (const link of panel.querySelectorAll('[data-menu-filter-link]')) {
                link.href = setParams(new URL(link.href));
            }
        }

        function populateCategories(entries, selected) {
            const values = [...new Set(entries.map((row) => row.dataset.category).filter(Boolean))];
            if (selected && !values.includes(selected)) values.push(selected);
            values.sort((a, b) => a.localeCompare(b, 'th'));
            category.replaceChildren(new Option(allLabel, ''), ...values.map((value) => new Option(value, value)));
            category.value = selected;
        }

        async function refresh() {
            const id = ++revision;
            const query = input.value.trim();
            const selected = category.value;
            const filtered = Boolean(query || selected);
            clear.disabled = !filtered;
            updateUrl(query, selected);
            if (filtered) {
                results.textContent = 'กำลังค้นหาเมนู…';
                content.setAttribute('aria-busy', 'true');
            }
            try {
                const entries = filtered ? await loadRows() : original;
                if (id !== revision) return;
                if (filtered) populateCategories(entries, selected);
                const words = normalize(query).split(/\s+/).filter(Boolean);
                const matches = entries.filter((row) => (!selected || row.dataset.category === selected)
                    && words.every((word) => normalize(row.dataset.search).includes(word)));
                rows.replaceChildren(...matches);
                content.hidden = !matches.length;
                empty.hidden = Boolean(matches.length);
                if (pagination) pagination.hidden = filtered;
                results.textContent = filtered ? `พบ ${matches.length.toLocaleString('th')} รายการ` : `${results.dataset.count} รายการ`;
            } catch {
                if (id === revision) results.textContent = 'ค้นหาทุกหน้าไม่สำเร็จ ลองค้นหาอีกครั้ง หรือล้างเพื่อกลับไปดูทีละหน้า';
            } finally {
                if (id === revision) content.removeAttribute('aria-busy');
            }
        }

        function loadRows() {
            if (!listing) listing = fetchPages().catch((error) => { listing = undefined; throw error; });
            return listing;
        }

        async function fetchPages() {
            const entries = [];
            // Use the existing status and pagination routes, limiting simultaneous page reads.
            for (let first = 1; first <= lastPage; first += 3) {
                const pages = Array.from({ length: Math.min(3, lastPage - first + 1) }, (_, offset) => first + offset);
                entries.push(...(await Promise.all(pages.map(fetchPage))).flat());
            }
            return entries;
        }

        async function fetchPage(page) {
            if (page === currentPage) return original;
            const url = new URL(panel.dataset.pageUrl, window.location.href);
            url.searchParams.set('page', page);
            url.searchParams.delete('q');
            url.searchParams.delete('category');
            const response = await fetch(url);
            if (!response.ok || response.redirected) throw new Error('Menu page unavailable');
            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            const body = parsed.querySelector('[data-menu-rows]');
            if (!body) throw new Error('Menu page missing');
            return [...body.querySelectorAll('[data-menu-row]')];
        }
    }

    function normalize(text) {
        return text.normalize('NFC').toLocaleLowerCase('th');
    }
})();
