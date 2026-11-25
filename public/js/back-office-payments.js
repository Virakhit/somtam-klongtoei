(() => {
    const paymentPage = document.querySelector('.payment-ui');
    if (!paymentPage) return;

    paymentPage.querySelector('[data-payment-focus]')?.focus();

    const rounds = paymentPage.querySelector('[data-payment-rounds]');
    if (rounds) {
        const compact = window.matchMedia('(max-width: 760px)');
        rounds.open = !compact.matches;
        compact.addEventListener('change', () => {
            if (!rounds.contains(document.activeElement)) rounds.open = !compact.matches;
        });
    }

    const form = paymentPage.querySelector('[data-payment-confirm]');
    const dialog = paymentPage.querySelector('[data-payment-review]');
    if (!form || typeof dialog?.showModal !== 'function') return;

    const total = BigInt(form.dataset.total);
    const cash = form.dataset.method === 'cash';
    const amount = form.elements.received_baht;
    const feedback = form.querySelector('#payment-feedback');
    const feedbackMessage = feedback?.querySelector('[data-feedback-message]');
    const feedbackAmount = feedback?.querySelector('[data-feedback-amount]');
    const keypad = form.querySelector('[data-keypad]');
    const fallback = form.querySelector('[data-review-fallback]');
    const reviewTrigger = form.querySelector('[data-review-trigger]');
    const reviewReceived = dialog.querySelector('[data-review-received]');
    const reviewChange = dialog.querySelector('[data-review-change]');
    const cancel = dialog.querySelector('[data-review-cancel]');
    const confirm = dialog.querySelector('[data-review-confirm]');
    const pending = dialog.querySelector('[data-review-pending]');
    let reviewed = false;
    let sending = false;

    fallback.querySelector('input').disabled = true;
    fallback.hidden = true;
    reviewTrigger.querySelector('[data-review-label]').textContent = 'ทวนยอดก่อนยืนยัน';

    function formatBaht(satang) {
        return (satang / 100n).toLocaleString('th-TH') + '.' + String(satang % 100n).padStart(2, '0') + ' บาท';
    }

    function readAmount() {
        const match = /^(\d{1,11})(?:\.(\d{1,2}))?$/.exec(amount.value);
        return match ? BigInt(match[1]) * 100n + BigInt((match[2] || '').padEnd(2, '0')) : null;
    }

    function renderFeedback(received) {
        if (!feedback) return false;

        const matches = received !== null && (cash ? received >= total : received === total);
        feedback.hidden = !cash && received === null;
        feedback.classList.toggle('payment-feedback--error', received !== null && !matches);
        if (cash) {
            feedbackMessage.textContent = received === null || matches ? 'เงินทอน' : 'เงินสดยังขาดอีก';
            feedbackAmount.textContent = received === null ? '—' : formatBaht(matches ? received - total : total - received);
        } else {
            feedbackMessage.textContent = matches ? 'ยอดโอนตรงกับยอดสุทธิ' : 'ยอดโอนต้องตรงกับยอดสุทธิ';
            feedbackAmount.textContent = received === null || matches ? '' : formatBaht(total);
        }
        return matches;
    }

    function amountChanged() {
        if (!feedback) return;

        amount.removeAttribute('aria-invalid');
        const serverError = form.querySelector('#amount-error');
        if (serverError) serverError.hidden = true;
        renderFeedback(readAmount());
    }

    amount.addEventListener('input', amountChanged);
    renderFeedback(readAmount());
    if (keypad) {
        keypad.addEventListener('click', (event) => {
            const key = event.target.closest('[data-key]')?.dataset.key;
            if (!key) return;

            const next = key === 'ลบ' ? amount.value.slice(0, -1) : (amount.value || (key === '.' ? '0' : '')) + key;
            if (key === 'ลบ' || /^\d{1,11}(?:\.\d{0,2})?$/.test(next)) {
                amount.value = next;
                amountChanged();
            }
        });
        keypad.hidden = false;
    }

    form.addEventListener('submit', (event) => {
        if (sending) {
            event.preventDefault();
            return;
        }

        if (reviewed) {
            sending = true;
            confirm.disabled = true;
            cancel.disabled = true;
            reviewTrigger.disabled = true;
            form.setAttribute('aria-busy', 'true');
            pending.hidden = false;
            return;
        }

        event.preventDefault();
        const received = readAmount();
        if (received === null || (feedback && !renderFeedback(received))) {
            amount.setAttribute('aria-invalid', 'true');
            amount.focus();
            return;
        }

        reviewReceived.textContent = formatBaht(received);
        if (cash) reviewChange.textContent = formatBaht(received - total);
        dialog.showModal();
    });

    cancel.addEventListener('click', () => {
        dialog.close();
        (feedback ? amount : reviewTrigger).focus();
    });
    confirm.addEventListener('click', () => {
        reviewed = true;
        form.requestSubmit();
        reviewed = false;
    });
    dialog.addEventListener('cancel', (event) => {
        if (sending) event.preventDefault();
    });
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;

        sending = false;
        confirm.disabled = false;
        cancel.disabled = false;
        reviewTrigger.disabled = false;
        form.removeAttribute('aria-busy');
        pending.hidden = true;
        if (dialog.open) dialog.close();
    });
})();
