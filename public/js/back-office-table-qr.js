const tableQrDialog = document.querySelector('[data-table-qr-dialog]');

if (tableQrDialog instanceof HTMLDialogElement) {
    const closeLink = tableQrDialog.querySelector('[data-table-qr-close]');
    tableQrDialog.open = false;
    tableQrDialog.showModal();

    tableQrDialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        closeLink.click();
    });

    renderTableQr(tableQrDialog);
}

async function renderTableQr(dialog) {
    const qrImage = dialog.querySelector('[data-table-qr]');
    const orderLink = dialog.querySelector('[data-table-order-link]');
    const printButton = dialog.querySelector('[data-table-qr-print]');

    try {
        const code = qrcode(0, 'M');
        code.addData(orderLink.href);
        code.make();

        qrImage.src = code.createDataURL(8, 32);
        await qrImage.decode();
    } catch {
        dialog.querySelector('[data-table-qr-error]').hidden = false;
        return;
    }

    qrImage.hidden = false;
    dialog.querySelector('[data-table-qr-help]').hidden = false;
    dialog.querySelector('[data-table-qr-print-options]').hidden = false;
    printButton.addEventListener('click', () => window.print());
}
