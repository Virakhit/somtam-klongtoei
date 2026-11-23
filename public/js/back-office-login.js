const passwordToggle = document.querySelector('[data-password-toggle]');
const passwordInput = document.getElementById(passwordToggle.getAttribute('aria-controls'));

passwordToggle.hidden = false;

passwordToggle.addEventListener('click', () => {
    const showPassword = passwordInput.type === 'password';
    passwordInput.type = showPassword ? 'text' : 'password';
    passwordToggle.setAttribute('aria-pressed', String(showPassword));
});

const form = passwordInput.form;
const submit = form.querySelector('button[type="submit"]');
const submitLabel = submit.textContent;

form.addEventListener('submit', () => {
    submit.disabled = true;
    submit.textContent = 'กำลังเข้าสู่ระบบ…';
});

window.addEventListener('pageshow', () => {
    submit.disabled = false;
    submit.textContent = submitLabel;
});
