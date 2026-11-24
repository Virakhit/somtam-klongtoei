const paymentSettings = document.querySelector('[data-shop-pay-settings]');

if (paymentSettings) {
    const file = paymentSettings.querySelector('[data-shop-pay-file]');
    const fileControl = paymentSettings.querySelector('[data-shop-pay-file-control]');
    const qrSubmit = file.form.querySelector('button[type="submit"]');
    const qrDraft = paymentSettings.querySelector('[data-shop-pay-draft-qr]');
    const previewImage = qrDraft.querySelector('[data-shop-pay-image]');
    const previewName = fileControl.querySelector('[data-shop-pay-filename]');
    const bankFields = [...paymentSettings.querySelectorAll('[data-shop-pay-saved]')];
    const bankForm = paymentSettings.querySelector('[data-shop-pay-form="bank"]');
    const bankEmpty = paymentSettings.querySelector('[data-shop-pay-bank-empty]');
    const bankPreview = paymentSettings.querySelector('[data-shop-pay-bank-preview]');
    const progress = paymentSettings.querySelector('[data-shop-pay-progress]');
    const forms = [...paymentSettings.querySelectorAll('[data-shop-pay-form]')];
    const supportedImages = ['image/png', 'image/jpeg', 'image/webp'];
    let previewUrl = null;

    function bankChanged() {
        return bankFields.some((field) => field.value.trim() !== field.dataset.shopPaySaved);
    }

    function updateDrafts() {
        file.form.toggleAttribute('data-settings-dirty', file.files.length > 0);
        bankForm.toggleAttribute('data-settings-dirty', bankChanged());
    }

    function updateQrPreview() {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        previewImage.hidden = true;
        previewImage.replaceChildren();

        const image = file.files[0];
        qrDraft.hidden = !image;
        qrSubmit.disabled = !image || file.form.hasAttribute('aria-busy');
        previewName.textContent = image ? image.name : 'ยังไม่ได้เลือกไฟล์';
        if (image) {
            if (supportedImages.includes(image.type) && image.size <= 2 * 1024 * 1024) {
                const url = URL.createObjectURL(image);
                const element = new Image(128, 128);
                previewUrl = url;
                element.alt = previewImage.dataset.shopPayImage;
                element.addEventListener('load', () => {
                    if (previewUrl !== url) return;
                    previewImage.replaceChildren(element);
                    previewImage.hidden = false;
                }, { once: true });
                element.src = url;
            }
        }
        updateDrafts();
    }

    file.addEventListener('change', updateQrPreview);
    for (const field of bankFields) {
        const output = paymentSettings.querySelector('[data-shop-pay-preview="' + field.name + '"]');
        field.addEventListener('input', () => {
            output.textContent = field.value.trim() || 'ยังไม่ได้กรอก';
            const hasDraft = bankFields.some((input) => input.value.trim() !== '');
            bankEmpty.hidden = hasDraft;
            bankPreview.hidden = !hasDraft;
            updateDrafts();
        });
    }

    for (const form of forms) {
        const button = form.querySelector('button[type="submit"]');
        const buttonLabel = button.textContent;
        const section = form.dataset.shopPayForm;

        form.addEventListener('submit', (event) => {
            if (button.disabled) {
                event.preventDefault();
                return;
            }

            form.setAttribute('aria-busy', 'true');
            button.disabled = true;
            button.textContent = section === 'remove' ? 'กำลังนำรูปออก…' : 'กำลังบันทึก…';
            progress.textContent = button.textContent;
        });

        window.addEventListener('pageshow', (event) => {
            if (!event.persisted) return;

            form.removeAttribute('aria-busy');
            button.disabled = false;
            button.textContent = buttonLabel;
        });
    }

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;

        progress.textContent = '';
        updateQrPreview();
    });
    fileControl.hidden = false;
    updateQrPreview();
}
