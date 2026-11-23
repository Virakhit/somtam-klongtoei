const tableQrImage = document.querySelector('[data-table-qr]');
const tableOrderLink = document.querySelector('[data-table-order-link]');

if (tableQrImage && tableOrderLink && typeof qrcode === 'function') {
    const code = qrcode(0, 'M');
    code.addData(tableOrderLink.href);
    code.make();

    tableQrImage.src = code.createDataURL(8, 32);
    tableQrImage.hidden = false;
    document.querySelector('[data-table-qr-help]').hidden = false;
}
