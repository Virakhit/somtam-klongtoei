(() => {
    const page = document.querySelector('[data-review-page]');
    if (!page) return;

    const toolbar = page.querySelector('[data-review-filters]');
    const cards = Array.from(page.querySelectorAll('[data-review-state]'));

    if (toolbar) {
        const buttons = toolbar.querySelectorAll('[data-review-filter]');
        const announcement = toolbar.querySelector('[data-review-filter-status]');
        const empty = page.querySelector('[data-review-empty]');
        const list = page.querySelector('#review-list');
        toolbar.hidden = false;

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                const pendingOnly = button.dataset.reviewFilter === 'pending';
                buttons.forEach((option) => option.setAttribute('aria-pressed', String(option === button)));
                let visible = 0;
                cards.forEach((card) => {
                    card.hidden = pendingOnly && card.dataset.reviewState !== 'pending';
                    if (!card.hidden) visible += 1;
                });
                const noMatches = visible === 0;
                empty.hidden = !noMatches;
                list.hidden = noMatches;
                announcement.textContent = visible ? `แสดง ${visible} รีวิวในหน้านี้` : 'ตอบครบแล้วในหน้านี้';
            });
        });
    }

    const resetForms = [];
    page.querySelectorAll('[data-review-form]').forEach((form) => {
        const editor = form.closest('details');
        const summary = editor.querySelector('summary');
        const submit = form.querySelector('button[type="submit"]');
        const close = form.querySelector('[data-review-close]');
        const status = form.querySelector('[data-review-pending]');
        const invalidField = form.querySelector('[data-review-invalid]');
        const error = form.querySelector('.reviews-error');
        let timer;

        invalidField?.addEventListener('input', () => {
            if (error.hidden || !invalidField.validity.valid || !invalidField.value.trim()) return;
            error.hidden = true;
            invalidField.removeAttribute('aria-invalid');
            const descriptions = invalidField.getAttribute('aria-describedby').split(' ');
            invalidField.setAttribute('aria-describedby', descriptions.filter((id) => id !== error.id).join(' '));
        });

        close.hidden = false;
        close.addEventListener('click', () => {
            editor.open = false;
            summary.focus();
        });

        form.addEventListener('submit', (event) => {
            if (submit.disabled) {
                event.preventDefault();
                return;
            }
            submit.disabled = true;
            close.disabled = true;
            timer = window.setTimeout(() => {
                status.textContent = 'กำลังบันทึกคำตอบ…';
            }, 200);
        });

        resetForms.push(() => {
            window.clearTimeout(timer);
            submit.disabled = false;
            close.disabled = false;
            status.textContent = '';
        });
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) resetForms.forEach((reset) => reset());
    });

    const invalid = page.querySelector('[data-review-invalid]');
    const saved = page.querySelector('[data-review-saved]');
    const target = document.getElementById(window.location.hash.slice(1));

    if (invalid) {
        invalid.focus();
    } else if (saved && target?.matches('[data-review-state]')) {
        window.addEventListener('pageshow', () => {
            target.prepend(saved);
            saved.focus();
        }, { once: true });
    }
})();
