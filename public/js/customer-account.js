const customerAccount = document.querySelector('.customer-account');

if (customerAccount) {
    const pending = new Map();
    const passwordToggles = customerAccount.querySelectorAll('[data-customer-password]');

    for (const toggle of passwordToggles) {
        const input = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!input) continue;

        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            const showing = input.type === 'password';
            input.type = showing ? 'text' : 'password';
            toggle.textContent = showing ? 'ซ่อน' : 'แสดง';
            toggle.setAttribute('aria-label', toggle.textContent + toggle.dataset.fieldLabel);
        });
    }

    for (const form of customerAccount.querySelectorAll('[data-customer-submit]')) {
        form.addEventListener('submit', (event) => {
            const group = form.closest('[data-customer-action-group]') ?? form;
            if (pending.has(group)) {
                event.preventDefault();
                return;
            }

            const button = event.submitter ?? form.querySelector('button[type="submit"]');
            if (!button?.dataset.pendingLabel) return;

            const label = button.querySelector('span') ?? button;
            const buttons = group.querySelectorAll('button[type="submit"]');
            pending.set(group, { form, label, text: label.textContent, buttons });
            form.setAttribute('aria-busy', 'true');
            for (const control of buttons) control.setAttribute('aria-disabled', 'true');
            label.textContent = button.dataset.pendingLabel;
        });
    }

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;

        for (const { form, label, text, buttons } of pending.values()) {
            form.removeAttribute('aria-busy');
            for (const button of buttons) button.removeAttribute('aria-disabled');
            label.textContent = text;
        }
        pending.clear();
    });

    customerAccount.querySelector('[data-customer-error], [data-customer-success]')?.focus();
}
