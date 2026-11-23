(() => {
    const form = document.querySelector('form[data-cash-total]');
    if (!form) return;

    const total = BigInt(form.dataset.cashTotal);
    const amount = form.elements.received_baht;
    const change = form.querySelector('output');
    const submit = form.querySelector('[type="submit"]');
    const keypad = form.querySelector('[data-keypad]');

    function formatBaht(satang) {
        return (satang / 100n).toLocaleString('th-TH') + '.' + String(satang % 100n).padStart(2, '0');
    }

    function update() {
        const match = /^(\d{1,11})(?:\.(\d{1,2}))?$/.exec(amount.value);
        if (!match) {
            change.textContent = 'เงินทอน —';
            submit.disabled = true;
            return;
        }
        const received = BigInt(match[1]) * 100n + BigInt((match[2] || '').padEnd(2, '0'));
        const difference = received - total;
        submit.disabled = difference < 0n;
        change.textContent = difference < 0n
            ? 'ขาดอีก ' + formatBaht(-difference) + ' บาท'
            : 'เงินทอน ' + formatBaht(difference) + ' บาท';
    }

    keypad.addEventListener('click', (event) => {
        const key = event.target.closest('button')?.dataset.key;
        if (!key) return;
        const next = key === 'ลบ' ? amount.value.slice(0, -1) : (amount.value || (key === '.' ? '0' : '')) + key;
        if (key === 'ลบ' || /^\d{1,11}(?:\.\d{0,2})?$/.test(next)) {
            amount.value = next;
            update();
        }
    });
    amount.addEventListener('input', update);
    window.addEventListener('pageshow', update);
    keypad.hidden = false;
    update();
})();
