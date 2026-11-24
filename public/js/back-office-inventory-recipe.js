(() => {
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-add-ingredient], [data-remove-ingredient]');
        const editor = button?.closest('[data-recipe-editor]');
        if (!editor) return;

        const lines = editor.querySelector('[data-recipe-lines]');
        const add = editor.querySelector('[data-add-ingredient]');
        const limit = Number(editor.dataset.limit);
        const announcement = editor.querySelector('[data-recipe-announcement]');

        if (button === add) {
            if (lines.children.length >= limit) return;
            const content = editor.querySelector('[data-recipe-template]').content.cloneNode(true);
            const index = editor.dataset.nextIndex;
            content.querySelectorAll('[name], [id], [for]').forEach((field) => {
                for (const attribute of ['name', 'id', 'for']) {
                    const value = field.getAttribute(attribute);
                    if (value) field.setAttribute(attribute, value.replace('__index__', index));
                }
            });
            editor.dataset.nextIndex = String(Number(index) + 1);
            lines.append(content);
            lines.lastElementChild.querySelector('select').focus();
            if (announcement) announcement.textContent = 'เพิ่มบรรทัดวัตถุดิบแล้ว';
        } else {
            const line = button.closest('[data-recipe-line]');
            const neighbor = line.nextElementSibling ?? line.previousElementSibling;
            line.remove();
            add.disabled = false;
            (neighbor?.querySelector('[data-remove-ingredient]') ?? add).focus();
            if (announcement) announcement.textContent = 'นำบรรทัดวัตถุดิบออกแล้ว';
        }

        add.disabled = lines.children.length >= limit;
        const limitNote = editor.querySelector('[data-recipe-limit]');
        if (limitNote) limitNote.hidden = !add.disabled;
        editor.dispatchEvent(new Event('input', { bubbles: true }));
    });

    function scaledQuantity(value) {
        const match = /^(-?)([0-9]{1,8})(?:\.([0-9]{1,4}))?$/.exec(value.trim());
        if (!match) return null;

        const [, sign, whole, fraction = ''] = match;
        const quantity = BigInt(whole) * 10000n + BigInt(fraction.padEnd(4, '0'));
        return sign ? -quantity : quantity;
    }

    function formatQuantity(value, unit, showPlus = false) {
        const absolute = value < 0n ? -value : value;
        const fraction = (absolute % 10000n).toString().padStart(4, '0').replace(/0+$/, '');
        const sign = value < 0n ? '-' : showPlus && value > 0n ? '+' : '';
        return sign + (absolute / 10000n).toString() + (fraction ? '.' + fraction : '') + ' ' + unit;
    }

    function refreshStockPreview(form) {
        const { stockKind, stockCurrent, stockUnit } = form.dataset;
        const input = form.elements.quantity;
        const value = scaledQuantity(input.value);
        const before = BigInt(stockCurrent);
        const valid = value !== null && (stockKind === 'count' ? value >= 0n : stockKind === 'receipt' ? value > 0n : value !== 0n);
        const change = valid ? (stockKind === 'count' ? value - before : value) : null;
        const values = { change, after: change === null ? null : before + change };

        for (const [key, quantity] of Object.entries(values)) {
            const output = form.querySelector('[data-stock-preview="' + key + '"]');
            output.textContent = quantity === null ? '—' : formatQuantity(quantity, stockUnit, key === 'change');
            output.classList.toggle('inventory-negative', quantity !== null && quantity < 0n);
        }

        input.setCustomValidity(!input.value.trim() || valid ? '' : 'กรอกจำนวนตามรูปแบบในคำแนะนำ รองรับทศนิยมสูงสุด 4 ตำแหน่ง');
        return [
            ['วัตถุดิบ', form.dataset.stockName],
            ['คงเหลือตอนเปิดฟอร์ม', formatQuantity(before, stockUnit)],
            ['เปลี่ยนแปลง', values.change === null ? '—' : formatQuantity(values.change, stockUnit, true)],
            ['ยอดหลังบันทึกโดยประมาณ', values.after === null ? '—' : formatQuantity(values.after, stockUnit)],
        ];
    }

    function refreshRecipeLines(form) {
        return [...form.querySelectorAll('[data-recipe-line]')].flatMap((line) => {
            const select = line.querySelector('[data-recipe-ingredient]');
            const input = line.querySelector('[data-recipe-quantity]');
            const option = select.selectedOptions[0];
            const unit = option.dataset.unit ?? '';
            const value = input.value.trim();
            line.querySelector('[data-recipe-unit]').textContent = unit;
            line.querySelector('[data-recipe-label-unit]').textContent = unit ? ' (' + unit + ')' : '';

            select.required = value !== '';
            input.required = select.value !== '';
            const quantity = scaledQuantity(value);
            input.setCustomValidity(!value || (quantity !== null && quantity > 0n) ? '' : 'ใส่จำนวนมากกว่า 0 และทศนิยมไม่เกิน 4 ตำแหน่ง');

            return select.value && quantity !== null ? [[option.dataset.ingredientName, formatQuantity(quantity, unit)]] : [];
        });
    }

    for (const form of document.querySelectorAll('.inventory-workspace [data-inventory-review-form]')) {
        const draft = form.querySelector('[data-review-draft]');
        const trigger = draft.querySelector('[data-review-trigger]');
        const review = form.querySelector('[data-inventory-review]');
        const confirm = review.querySelector('[data-review-confirm]');
        const edit = review.querySelector('[data-review-edit]');
        const description = review.querySelector('[data-review-message]');
        const defaultDescription = description.textContent;
        const result = review.querySelector('[data-review-values]');
        const progress = form.querySelector('[data-save-progress]');
        const unitLabel = form.querySelector('[data-ingredient-unit]');
        let submitting = false;

        trigger.textContent = trigger.dataset.reviewTrigger;
        trigger.setAttribute('aria-controls', review.id);
        trigger.setAttribute('aria-expanded', 'false');

        const refresh = () => {
            if (form.hasAttribute('data-stock-recipe')) return refreshRecipeLines(form);
            if (form.dataset.stockKind) return refreshStockPreview(form);
            if (unitLabel) unitLabel.textContent = form.querySelector('#inv-base_unit').value.trim();
            return [];
        };

        const showReview = (visible) => {
            draft.hidden = visible;
            trigger.disabled = visible;
            review.hidden = !visible;
            trigger.setAttribute('aria-expanded', String(visible));
        };

        form.addEventListener('input', () => {
            refresh();
            if (!review.hidden) showReview(false);
        });
        edit.addEventListener('click', () => {
            showReview(false);
            trigger.focus();
        });

        form.addEventListener('submit', (event) => {
            if (submitting) {
                event.preventDefault();
                return;
            }
            if (event.submitter === confirm && !review.hidden) {
                submitting = true;
                confirm.disabled = true;
                edit.disabled = true;
                progress.hidden = false;
                form.setAttribute('aria-busy', 'true');
                return;
            }

            event.preventDefault();
            const entries = refresh();
            for (const field of form.querySelectorAll('[data-review-label]')) {
                const value = field.value.trim();
                const unit = field.dataset.reviewUnit ? form.querySelector(field.dataset.reviewUnit).value.trim() : '';
                if (value) entries.push([field.dataset.reviewLabel, unit ? value + ' ' + unit : value]);
            }

            const nodes = entries.map(([label, value]) => {
                const pair = document.createElement('div');
                const term = document.createElement('dt');
                const detail = document.createElement('dd');
                term.textContent = label;
                detail.textContent = value;
                pair.append(term, detail);
                return pair;
            });
            result.replaceChildren(...nodes);
            description.textContent = form.hasAttribute('data-stock-recipe') && entries.length === 0
                ? 'สูตรจะว่าง ออเดอร์ที่เริ่มเตรียมหลังบันทึกจะหยุดตัดสต๊อกตามสูตรของเมนูนี้'
                : defaultDescription;
            description.hidden = !description.textContent.trim();
            showReview(true);
            review.querySelector('h2').focus();
        });

        window.addEventListener('pageshow', (event) => {
            if (!event.persisted) return;
            submitting = false;
            confirm.disabled = false;
            edit.disabled = false;
            progress.hidden = true;
            form.removeAttribute('aria-busy');
            showReview(false);
            refresh();
        });
        refresh();
    }

    const errorSummary = document.querySelector('.inventory-workspace [data-inventory-error]');
    if (errorSummary) {
        errorSummary.focus();
        errorSummary.addEventListener('click', (event) => {
            const link = event.target.closest('a[href^="#"]');
            const field = link && document.getElementById(link.hash.slice(1));
            if (!field) return;
            event.preventDefault();
            field.focus();
        });
    }
})();
