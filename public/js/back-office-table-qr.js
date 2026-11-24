const tableQrDialog = document.querySelector('[data-table-qr-dialog]');

if (tableQrDialog instanceof HTMLDialogElement) {
    const closeLink = tableQrDialog.querySelector('[data-table-qr-close]');
    tableQrDialog.open = false;
    tableQrDialog.showModal();

    closeLink.addEventListener('click', (event) => {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        window.location.replace(closeLink.href);
    });

    tableQrDialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        closeLink.click();
    });

    renderTableQr(tableQrDialog);
}

async function renderTableQr(dialog) {
    const stage = dialog.querySelector('[data-table-qr-alt]');
    const qrImage = new Image(216, 216);
    qrImage.alt = stage.dataset.tableQrAlt;
    qrImage.setAttribute('data-table-qr', '');

    const orderLink = dialog.querySelector('[data-table-order-link]');
    const printOptions = dialog.querySelector('[data-table-qr-print-options]');
    const printButton = dialog.querySelector('[data-table-qr-print]');
    const pdfButton = dialog.querySelector('[data-table-qr-pdf]');
    const status = dialog.querySelector('[data-table-qr-status]');

    dialog.dataset.tableQrState = 'loading';
    status.textContent = 'กำลังสร้าง QR…';

    try {
        const code = qrcode(0, 'M');
        code.addData(orderLink.href);
        code.make();

        qrImage.src = code.createDataURL(8, 32);
        await qrImage.decode();
    } catch {
        dialog.dataset.tableQrState = 'error';
        status.textContent = 'สร้าง QR ไม่สำเร็จ ใช้ลิงก์สั่งอาหารได้';
        return;
    }

    stage.prepend(qrImage);
    dialog.querySelector('[data-table-qr-help]').hidden = false;
    status.classList.add('workspace-visually-hidden');
    status.textContent = 'QR พร้อมสแกนและพิมพ์';
    dialog.dataset.tableQrState = 'ready';

    const printSlip = dialog.querySelector('.table-qr-slip').cloneNode(true);
    printSlip.classList.add('table-qr-print-slip', 'table-qr-surface');
    printSlip.querySelector('#table-qr-table').removeAttribute('id');
    printSlip.querySelector('[data-table-qr-status]').remove();
    document.body.append(printSlip);

    printOptions.disabled = false;
    pdfButton.disabled = false;
    printButton.addEventListener('click', () => {
        delete printSlip.dataset.tableQrCompact;
        window.print();
    });
    pdfButton.addEventListener('click', () => {
        printSlip.dataset.tableQrCompact = '';
        window.print();
    });
    window.addEventListener('afterprint', () => delete printSlip.dataset.tableQrCompact);
}
