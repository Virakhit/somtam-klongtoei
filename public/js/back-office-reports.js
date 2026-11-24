const reportFilters = document.querySelector('[data-reports-filters]');

if (reportFilters) {
    const form = reportFilters.querySelector('form');
    const apply = reportFilters.querySelector('[data-reports-apply]');
    const status = reportFilters.querySelector('[data-reports-status]');
    const draft = reportFilters.querySelector('[data-reports-draft]');
    const dates = Array.from(form.querySelectorAll('input[type="date"]'));
    const applyLabel = apply.textContent;
    let pending;

    function updateDraft() {
        if (!draft || pending) {
            return;
        }

        const edited = dates.some((input) => input.value !== input.defaultValue);
        draft.hidden = !edited;
        const message = edited ? draft.textContent : '';
        if (status.textContent !== message) {
            status.textContent = message;
        }
    }

    function showPending(event, control) {
        if (event.defaultPrevented) {
            return;
        }

        if (pending) {
            event.preventDefault();
            return;
        }

        pending = control;
        control.setAttribute('aria-disabled', 'true');
        form.setAttribute('aria-busy', 'true');
        if (draft) {
            draft.hidden = true;
        }
        apply.textContent = 'กำลังโหลด…';
        status.textContent = 'กำลังโหลดรายงาน';
    }

    form.addEventListener('input', updateDraft);
    form.addEventListener('change', updateDraft);
    form.addEventListener('submit', (event) => showPending(event, apply));
    reportFilters.addEventListener('click', (event) => {
        const preset = event.target.closest('[data-reports-preset]');
        if (preset && event.button === 0 && !event.altKey && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
            showPending(event, preset);
        }
    });

    window.addEventListener('pageshow', () => {
        pending?.removeAttribute('aria-disabled');
        pending = undefined;
        form.removeAttribute('aria-busy');
        apply.textContent = applyLabel;
        if (draft) {
            updateDraft();
        } else {
            status.textContent = '';
        }
    });

    reportFilters.querySelector('[data-reports-errors]')?.focus();
}
