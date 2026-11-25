(() => {
    const root = document.querySelector('[data-receipt-export]');
    if (!root) return;

    const button = root.querySelector('[data-receipt-button]');
    const status = root.querySelector('[data-receipt-status]');
    const result = root.querySelector('[data-receipt-result]');
    const logo = root.querySelector('[data-receipt-logo]');
    const width = 640;
    const left = 32;
    const right = width - left;
    const quantityX = 440;
    const lineHeight = 28;
    const maxHeight = 1800;
    const maxPages = 16;
    const footerSpace = 48;
    const ink = '#1e1e1e';
    const muted = '#4b5563';
    const divider = '#e5e7eb';
    const green = '#0e4d2d';
    const greenLight = '#e8f7ed';
    const white = '#ffffff';
    const font = (weight, size) => weight + ' ' + size + 'px "Noto Sans Thai", sans-serif';
    const words = typeof Intl.Segmenter === 'function' ? new Intl.Segmenter('th', { granularity: 'word' }) : null;
    const characters = typeof Intl.Segmenter === 'function' ? new Intl.Segmenter('th', { granularity: 'grapheme' }) : null;
    const longReceipt = 'บิลยาวเกินขนาดภาพที่รองรับ ใช้เมนูพิมพ์ของเบราว์เซอร์เพื่อเก็บบิลทุกหน้าได้';
    const imageError = 'สร้างรูปบิลไม่สำเร็จ ลองกดบันทึกอีกครั้ง หรือใช้เมนูพิมพ์ของเบราว์เซอร์';
    let previews = [];

    function wrap(ctx, value, availableWidth) {
        const lines = [];
        for (const paragraph of String(value).split(/\r?\n/)) {
            let line = '';
            const segments = words ? Array.from(words.segment(paragraph), ({ segment }) => segment) : paragraph.match(/\S+|\s+/gu) ?? [];
            for (const segment of segments) {
                if (ctx.measureText(line + segment).width <= availableWidth) {
                    line += segment;
                    continue;
                }
                if (line.trim()) lines.push(line.trimEnd());
                line = segment.trimStart();
                if (ctx.measureText(line).width > availableWidth) {
                    const graphemes = characters ? Array.from(characters.segment(line), ({ segment }) => segment) : line.match(/\P{Mark}\p{Mark}*|\p{Mark}+/gu) ?? [];
                    line = '';
                    for (const character of graphemes) {
                        if (line && ctx.measureText(line + character).width > availableWidth) {
                            lines.push(line);
                            line = '';
                        }
                        line += character;
                    }
                }
            }
            lines.push(line.trimEnd());
        }
        return lines;
    }

    function layout(ctx, receipt) {
        ctx.font = font(700, 24);
        const shopLines = wrap(ctx, receipt.shop, right - 104);
        const brandHeight = Math.max(108, 68 + 29 * shopLines.length);
        const start = brandHeight + 232;
        const usable = maxHeight - footerSpace;
        const pages = [{ y: start, rows: [] }];
        let page = pages[0];

        function nextPage() {
            if (pages.length >= maxPages) throw new Error(longReceipt);
            page = { y: start, rows: [] };
            pages.push(page);
        }

        for (const item of receipt.items) {
            ctx.font = font(700, 20);
            const lines = wrap(ctx, item.name, quantityX - left - 66).map((text) => ({ text, option: false }));
            ctx.font = font(400, 17);
            const details = [...item.options];
            if (item.cancelledQuantity) {
                details.push('สั่ง ' + (item.quantity + item.cancelledQuantity) + ' · ตัดออก ' + item.cancelledQuantity);
            }
            for (const option of details) {
                const optionLines = wrap(ctx, option, quantityX - left - 84);
                optionLines.forEach((text, index) => lines.push({ text, option: true, bullet: index === 0 }));
            }

            const rowHeight = lines.length * lineHeight + 20;
            if (page.y + rowHeight > usable && rowHeight <= usable - start) nextPage();

            let offset = 0;
            while (offset < lines.length) {
                const continuation = offset > 0 ? lineHeight : 0;
                const room = Math.floor((usable - page.y - 20 - continuation) / lineHeight);
                if (room <= 0) {
                    nextPage();
                    continue;
                }
                const fragment = lines.slice(offset, offset + room);
                page.rows.push({ y: page.y, fragment, item, first: offset === 0 });
                page.y += fragment.length * lineHeight + 20 + continuation;
                offset += fragment.length;
            }
        }

        const totalsHeight = 48 + (receipt.totals.length + receipt.cash.length) * lineHeight;
        if (page.y + totalsHeight > usable) nextPage();
        page.totals = page.y;
        page.y += totalsHeight;
        return { pages, shopLines, brandHeight };
    }

    function draw(canvas, receipt, page, design, index) {
        const height = page.y + footerSpace;
        const scale = 2;
        canvas.width = width * scale;
        canvas.height = height * scale;
        const ctx = canvas.getContext('2d');
        ctx.scale(scale, scale);
        ctx.textBaseline = 'top';

        function fill(color, x, y, w, h) {
            ctx.fillStyle = color;
            ctx.fillRect(x, y, w, h);
        }

        function text(value, x, y, { weight = 400, size = 20, color = ink, align = 'left', maxWidth = right - left } = {}) {
            ctx.fillStyle = color;
            ctx.font = font(weight, size);
            ctx.textAlign = align;
            ctx.fillText(String(value), x, y, maxWidth);
        }

        function rule(y, dashed = false) {
            ctx.strokeStyle = dashed ? muted : divider;
            ctx.setLineDash(dashed ? [6, 5] : []);
            ctx.beginPath();
            ctx.moveTo(left, y);
            ctx.lineTo(right, y);
            ctx.stroke();
        }

        fill(white, 0, 0, width, height);
        fill(green, 0, 0, width, design.brandHeight);
        fill(white, left, 26, 56, 56);
        ctx.drawImage(logo, left + 4, 30, 48, 48);
        design.shopLines.forEach((line, i) => text(line, 104, 20 + i * 29, { weight: 700, size: 24, color: white }));
        text('ใบสรุปการชำระเงิน', 104, 30 + design.shopLines.length * 29, { size: 20, color: white });

        let y = design.brandHeight + 16;
        fill(greenLight, left, y, right - left, 52);
        text('ชำระแล้ว', left + 12, y + 14, { weight: 700, color: green });
        text(receipt.paid, right - 12, y + 11, { weight: 800, size: 25, color: green, align: 'right', maxWidth: 300 });
        y += 66;
        for (const [label, value] of [
            ['โต๊ะ', receipt.table],
            ['เลขอ้างอิงบิล', '#' + receipt.reference],
            ['วิธีชำระ', receipt.method],
            ['ชำระเมื่อ', receipt.confirmedAt],
        ]) {
            text(label, left, y, { color: muted });
            text(value, right, y, { align: 'right', maxWidth: 410 });
            y += 26;
        }

        text('รายการ', left, y + 12, { weight: 700, color: muted });
        text('จำนวน', quantityX, y + 12, { weight: 700, color: muted, align: 'right' });
        text('ราคา', right, y + 12, { weight: 700, color: muted, align: 'right' });

        for (const row of page.rows) {
            rule(row.y);
            let lineY = row.y + 10;
            if (row.first) {
                text(row.item.quantity, quantityX, lineY, { align: 'right', maxWidth: 56 });
                text(row.item.amount, right, lineY, { align: 'right', maxWidth: right - quantityX - 10 });
            } else {
                text('รายการต่อจากหน้าก่อน', left, lineY, { color: muted, size: 17 });
                lineY += lineHeight;
            }
            for (const line of row.fragment) {
                if (line.bullet) {
                    ctx.fillStyle = muted;
                    ctx.beginPath();
                    ctx.arc(left + 3, lineY + 13, 2, 0, Math.PI * 2);
                    ctx.fill();
                }
                text(line.text, line.option ? left + 14 : left, lineY,
                    { color: line.option ? muted : ink, size: line.option ? 17 : 20, weight: line.option ? 400 : 700 });
                lineY += lineHeight;
            }
        }

        if (page.totals !== undefined) {
            rule(page.totals, true);
            y = page.totals + 9;
            for (const total of [...receipt.totals, { label: 'ยอดชำระสุทธิ', amount: receipt.paid, net: true }, ...receipt.cash]) {
                const style = total.net ? { weight: 800, size: 24, color: green } : {};
                text(total.label, left, y, style);
                text(total.amount, right, y, { ...style, align: 'right', maxWidth: 300 });
                y += total.net ? 36 : lineHeight;
            }
        }

        if (design.pages.length > 1) text('หน้า ' + (index + 1) + ' / ' + design.pages.length, right, height - 30, { color: muted, size: 16, align: 'right' });
    }

    async function makeImages(receipt) {
        await Promise.all([logo.decode(), ...[400, 700, 800].map((weight) => document.fonts.load(font(weight, 20), 'ก฿A123'))]);
        const canvas = document.createElement('canvas');
        const design = layout(canvas.getContext('2d'), receipt);
        const images = [];
        for (const [index, page] of design.pages.entries()) {
            draw(canvas, receipt, page, design, index);
            const image = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
            if (!image) throw new Error(imageError);
            images.push(image);
        }
        return images;
    }

    function showLinks(images, reference) {
        const list = document.createElement('ul');
        const multiple = images.length > 1;
        images.forEach((image, index) => {
            const url = URL.createObjectURL(image);
            previews.push(url);
            const suffix = multiple ? ' หน้า ' + (index + 1) : '';
            const row = document.createElement('li');
            const download = document.createElement('a');
            download.href = url;
            download.download = 'somtam-bill-' + reference + (multiple ? '-page-' + (index + 1) : '') + '.png';
            download.className = 'customer-button customer-button--secondary';
            download.textContent = 'ดาวน์โหลด PNG' + suffix;

            const view = document.createElement('a');
            view.href = url;
            view.target = '_blank';
            view.rel = 'noopener noreferrer';
            view.className = 'customer-link';
            view.textContent = 'เปิดภาพ' + suffix + ' (แท็บใหม่)';
            row.append(download, view);
            list.append(row);
        });
        result.replaceChildren(list);
        result.hidden = false;
    }

    button.hidden = false;
    button.addEventListener('click', async () => {
        button.disabled = true;
        previews.forEach((url) => URL.revokeObjectURL(url));
        previews = [];
        result.hidden = true;
        result.replaceChildren();
        status.hidden = false;
        status.removeAttribute('data-error');
        status.textContent = 'กำลังสร้างรูปบิล…';
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);

        try {
            const response = await fetch(root.dataset.receiptExport, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                redirect: 'error',
                signal: controller.signal,
            });
            const receipt = await response.json();
            clearTimeout(timeout);
            if (!response.ok) {
                if (response.status === 410) {
                    root.querySelector('.round-receipt__paper').hidden = true;
                    button.hidden = true;
                    root.querySelector('.round-receipt__actions a').focus();
                }
                status.setAttribute('data-error', '');
                status.textContent = receipt.message ?? imageError;
                return;
            }
            const images = await makeImages(receipt);
            showLinks(images, receipt.reference);
            status.textContent = images.length > 1 ? 'รูปบิลพร้อมบันทึก ' + images.length + ' หน้า' : 'รูปบิลพร้อมบันทึก';
        } catch (error) {
            status.setAttribute('data-error', '');
            status.textContent = error.message === longReceipt ? longReceipt : imageError;
        } finally {
            clearTimeout(timeout);
            button.disabled = false;
        }
    });
})();
