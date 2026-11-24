(() => {
    const page = document.querySelector('.account-ui');
    if (!page) return;

    const passwordForm = page.querySelector('[data-password-form]');
    if (passwordForm) {
        const password = passwordForm.elements.password;
        const confirmation = passwordForm.elements.password_confirmation;
        const summary = page.querySelector('[data-password-summary]');
        const summaryList = summary.querySelector('ul');
        const counter = page.querySelector('[data-password-count]');
        const encoder = new TextEncoder();
        const touched = new Set();

        function passwordError() {
            if (!password.value) return 'กรอกรหัสผ่านใหม่';
            if (Array.from(password.value).length < 12) return 'ตั้งรหัสผ่านอย่างน้อย 12 ตัวอักษร';
            if (encoder.encode(password.value).length > 72) return 'รหัสผ่านเกิน 72 ไบต์ กรุณาใช้รหัสผ่านที่สั้นลง';
            if (password.value.includes('\u0000')) return 'รหัสผ่านต้องไม่มีอักขระ NUL';
            return '';
        }

        function confirmationError() {
            if (!confirmation.value) return 'กรอกรหัสผ่านใหม่อีกครั้งเพื่อยืนยัน';
            if (confirmation.value !== password.value) return 'รหัสผ่านใหม่ทั้งสองช่องต้องตรงกัน';
            return '';
        }

        function showFieldError(input, message) {
            const error = page.querySelector(`#${input.id}-error`);
            error.textContent = message;
            error.hidden = !message;
            if (message) {
                input.setAttribute('aria-invalid', 'true');
            } else {
                input.removeAttribute('aria-invalid');
            }
        }

        passwordForm.noValidate = true;
        for (const [input, validate] of [[password, passwordError], [confirmation, confirmationError]]) {
            let changed = false;

            input.addEventListener('blur', () => {
                if (!changed) return;
                touched.add(input);
                showFieldError(input, validate());
            });

            input.addEventListener('input', () => {
                changed = true;
                summary.hidden = true;
                if (touched.has(input) || input.hasAttribute('aria-invalid')) {
                    showFieldError(input, validate());
                }
            });
        }

        password.addEventListener('input', () => {
            const characters = Array.from(password.value).length;
            const bytes = encoder.encode(password.value).length;
            counter.textContent = `${characters} ตัวอักษร · ${bytes} จาก 72 ไบต์`;
            counter.hidden = characters === 0;
            if (touched.has(confirmation) && confirmation.value) {
                showFieldError(confirmation, confirmationError());
            }
        });

        for (const button of page.querySelectorAll('[data-password-toggle]')) {
            const input = passwordForm.elements.namedItem(button.getAttribute('aria-controls'));
            button.hidden = false;
            button.addEventListener('click', () => {
                const showing = input.type === 'password';
                input.type = showing ? 'text' : 'password';
                button.textContent = showing ? 'ซ่อน' : 'แสดง';
                button.setAttribute('aria-label', button.textContent + button.dataset.label);
            });
        }

        passwordForm.addEventListener('submit', (event) => {
            const fields = [[password, passwordError()], [confirmation, confirmationError()]];
            summaryList.replaceChildren();

            for (const [input, message] of fields) {
                touched.add(input);
                showFieldError(input, message);
                if (!message) continue;

                const item = document.createElement('li');
                const link = document.createElement('a');
                link.href = '#' + input.id;
                link.textContent = message;
                item.append(link);
                summaryList.append(item);
            }

            summary.hidden = summaryList.childElementCount === 0;
            if (!summary.hidden) {
                event.preventDefault();
                summary.focus();
            }
        });
    }

    const role = page.querySelector('[data-current-role]');
    if (role) {
        const impact = page.querySelector('#account-role-impact');
        const warning = page.querySelector('[data-role-warning]');
        const save = page.querySelector('[data-save-account]');
        impact.hidden = false;

        role.addEventListener('change', () => {
            const changed = role.value !== role.dataset.currentRole;
            impact.textContent = role.selectedOptions[0].dataset.roleImpact;
            warning.hidden = !changed;
            save.textContent = changed ? 'บันทึกข้อมูลและเปลี่ยนสิทธิ์' : 'บันทึกข้อมูล';
        });
    }

    const suspension = page.querySelector('[data-suspend-details]');
    if (suspension) {
        const cancel = suspension.querySelector('[data-cancel-suspend]');
        const summary = suspension.querySelector('summary');
        const confirmation = suspension.querySelector('form');
        cancel.hidden = false;
        summary.addEventListener('click', () => {
            requestAnimationFrame(() => {
                if (suspension.open) confirmation.scrollIntoView({ block: 'nearest' });
            });
        });
        cancel.addEventListener('click', () => {
            suspension.open = false;
            summary.focus();
        });
    }

    const backLinks = page.querySelectorAll('[data-account-back]');
    const back = backLinks[0];
    const returnKey = `back-office:account-return:${location.pathname}`;
    if (back && page.querySelector('[data-account-saved]')) {
        try {
            const saved = sessionStorage.getItem(returnKey);
            sessionStorage.removeItem(returnKey);
            if (saved && !new URL(back.href).search) {
                const list = new URL(saved);
                if (list.origin === location.origin && list.pathname === back.dataset.accountBack) {
                    for (const link of backLinks) link.href = list.href;

                    const edit = new URL(location.href);
                    for (const key of ['q', 'account', 'status', 'created', 'page']) {
                        if (list.searchParams.has(key)) edit.searchParams.set(`from[${key}]`, list.searchParams.get(key));
                    }
                    history.replaceState(history.state, '', edit);
                }
            }
        } catch {
            // The regular back link works when browser storage is unavailable.
        }
    }

    const progress = page.querySelector('[data-account-progress]');
    const pending = new Map();
    for (const form of page.querySelectorAll('[data-account-form]')) {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) return;
            if (pending.size > 0) {
                event.preventDefault();
                return;
            }
            if (back) {
                try {
                    if (new URL(back.href).search) {
                        sessionStorage.setItem(returnKey, back.href);
                    } else {
                        sessionStorage.removeItem(returnKey);
                    }
                } catch {
                    // Optional list context does not affect the form submission.
                }
            }

            const button = event.submitter ?? form.querySelector('[data-pending-text]');
            if (!button?.dataset.pendingText) return;
            pending.set(button, button.textContent);
            button.disabled = true;
            button.textContent = button.dataset.pendingText;
            form.setAttribute('aria-busy', 'true');
            progress.textContent = button.textContent;
        });
    }

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        for (const [button, text] of pending) {
            button.disabled = false;
            button.textContent = text;
            button.form.removeAttribute('aria-busy');
        }
        pending.clear();
        progress.textContent = '';
    });

    page.querySelector('[data-account-feedback]')?.focus();
})();
