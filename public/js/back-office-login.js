const form = document.querySelector('[data-login-form]');
const submit = form.querySelector('button[type="submit"]');
const submitLabel = submit.textContent;
const status = document.querySelector('[data-login-status]');
const summary = form.querySelector('[data-login-errors]');
const summaryTitle = summary.querySelector('h2');
const summaryList = summary.querySelector('[data-field-summary]');
const authError = document.getElementById('login-auth-error');

const fields = Array.from(summaryList.querySelectorAll('[data-error-link]'), (link) => {
    const name = link.dataset.errorLink;

    return {
        name,
        link,
        control: form.elements.namedItem(name),
        message: document.getElementById(`${name}-error`),
    };
});
const missingMessages = {
    email: 'กรอกอีเมล',
    username: 'กรอกชื่อผู้ใช้หรืออีเมลพนักงาน',
    password: 'กรอกรหัสผ่าน',
};

const password = form.elements.password;
const passwordToggle = form.querySelector('[data-password-toggle]');
const passwordAction = passwordToggle.querySelector('[data-password-action]');
let submitting = false;

function setPasswordVisibility(visible) {
    password.type = visible ? 'text' : 'password';
    passwordToggle.dataset.visible = String(visible);
    passwordToggle.setAttribute('aria-label', visible ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน');
    passwordAction.textContent = visible ? 'ซ่อน' : 'แสดง';
}

function getFieldError(field) {
    const validity = field.control.validity;

    if (validity.valueMissing) return missingMessages[field.name];
    if (validity.typeMismatch && field.name === 'email') return 'กรอกอีเมลให้ถูกต้อง';

    return '';
}

function showFieldError(field, message) {
    field.message.textContent = message;
    field.message.hidden = !message;
    field.link.textContent = message;
    field.link.parentElement.hidden = !message;

    if (message) {
        field.control.setAttribute('aria-invalid', 'true');
    } else {
        field.control.removeAttribute('aria-invalid');
    }
}

function updateSummary() {
    summaryList.hidden = !fields.some(({ message }) => !message.hidden);
    summary.hidden = authError.hidden && summaryList.hidden;
}

passwordToggle.hidden = false;
passwordToggle.addEventListener('click', () => setPasswordVisibility(password.type === 'password'));

// Keep native validation when JavaScript is unavailable.
form.noValidate = true;
form.addEventListener('input', (event) => {
    const field = fields.find(({ name }) => name === event.target.name);
    if (field && !field.message.hidden && !getFieldError(field)) {
        showFieldError(field, '');
        updateSummary();
    }
});

form.addEventListener('submit', (event) => {
    if (submitting) {
        event.preventDefault();
        return;
    }

    authError.hidden = true;
    summary.removeAttribute('aria-describedby');
    summaryTitle.textContent = 'ตรวจสอบข้อมูลก่อนเข้าสู่ระบบ';

    for (const field of fields) {
        showFieldError(field, getFieldError(field));
    }
    updateSummary();

    if (!summary.hidden) {
        event.preventDefault();
        summary.focus();
        return;
    }

    setPasswordVisibility(false);
    submitting = true;
    form.setAttribute('aria-busy', 'true');
    submit.disabled = true;
    submit.textContent = 'กำลังเข้าสู่ระบบ…';
    status.textContent = submit.textContent;
});

window.addEventListener('pageshow', () => {
    if (submitting) setPasswordVisibility(false);
    submitting = false;
    form.removeAttribute('aria-busy');
    submit.disabled = false;
    status.textContent = '';
    submit.textContent = submitLabel;
});

if (!summary.hidden) summary.focus();
