const notification = document.querySelector('[data-order-notifications]');

if (notification) {
    const label = notification.querySelector('[data-pending-label]');
    const link = notification.querySelector('[data-pending-link]');
    let refreshing = false;

    const refreshOrders = async () => {
        if (refreshing || document.hidden) return;
        refreshing = true;

        try {
            const response = await fetch(notification.dataset.orderNotifications, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: AbortSignal.timeout(6000),
            });
            if (!response.ok) return;

            const { count, latest_url: latestUrl } = await response.json();
            const text = `${count} ออเดอร์รอรับ`;
            if (label.textContent !== text) label.textContent = text;
            if (latestUrl && link.href !== latestUrl) link.href = latestUrl;
            notification.hidden = !latestUrl;
        } catch {
            // Keep the last visible count until the next successful poll.
        } finally {
            refreshing = false;
        }
    };

    window.setInterval(refreshOrders, 8000);
    document.addEventListener('visibilitychange', refreshOrders);
}

document.querySelectorAll('[data-cancel-order]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm('ยืนยันการยกเลิกออเดอร์นี้หรือไม่?')) event.preventDefault();
    });
});

const compose = document.querySelector('[data-order-compose]');
const cart = compose?.querySelector('[data-order-cart]');

if (cart) {
    const lines = new Map();
    const template = compose.querySelector('[data-cart-line]');
    const list = cart.querySelector('[data-cart-lines]');
    const empty = cart.querySelector('[data-cart-empty]');
    const count = compose.querySelector('[data-cart-count]');
    const total = cart.querySelector('[data-cart-total]');
    const error = cart.querySelector('[data-cart-error]');
    const success = cart.querySelector('[data-cart-success]');
    const send = cart.querySelector('[data-send-order]');
    const continueLink = cart.querySelector('[data-order-continue]');
    const addButtons = compose.querySelectorAll('.orders-add');
    const baht = new Intl.NumberFormat('th-TH', { style: 'currency', currency: 'THB' });
    let pendingPayload = null;
    let sending = false;

    const showError = (message) => {
        error.textContent = message;
        error.hidden = false;
        error.focus();
    };

    const refreshCart = () => {
        let units = 0;
        let satang = 0;
        for (const line of lines.values()) {
            const quantity = line.quantity.valueAsNumber;
            const valid = line.quantity.validity.valid;
            const lineTotal = valid ? quantity * line.unitPrice : 0;
            if (valid) units += quantity;
            satang += lineTotal;
            line.total.textContent = valid ? baht.format(lineTotal / 100) : '–';
        }
        count.textContent = units;
        total.textContent = baht.format(satang / 100);
        empty.hidden = lines.size > 0;
        send.disabled = lines.size === 0;
    };

    const lockCart = (locked) => {
        addButtons.forEach((button) => { button.disabled = locked; });
        list.querySelectorAll('input, button').forEach((control) => { control.disabled = locked; });
    };

    compose.querySelectorAll('[data-menu-item]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (pendingPayload) return;

            const selections = [...form.querySelectorAll('option[data-option-name]:checked, input[data-option-name]:checked')];
            const optionIds = selections.map((option) => Number(option.value));
            optionIds.sort((first, second) => first - second);
            const itemId = Number(form.dataset.menuItem);
            const key = JSON.stringify([itemId, optionIds]);
            const existing = lines.get(key);

            if (existing) {
                if (existing.quantity.valueAsNumber >= 99) {
                    showError('เพิ่มได้สูงสุด 99 ชิ้นต่อรายการ');
                    return;
                }
                existing.quantity.value = (existing.quantity.valueAsNumber || 0) + 1;
            } else {
                if (lines.size === 30) {
                    showError('เลือกได้สูงสุด 30 รายการต่อออเดอร์');
                    return;
                }

                const row = template.content.firstElementChild.cloneNode(true);
                const name = form.querySelector('[data-menu-name]').textContent;
                const quantity = row.querySelector('input');
                const lineTotal = row.querySelector('[data-line-total]');
                const remove = row.querySelector('[data-remove-line]');
                row.querySelector('[data-line-name]').textContent = name;
                row.querySelector('[data-line-options]').textContent = selections.map((option) => option.dataset.optionName).join(' · ');
                quantity.setAttribute('aria-label', `จำนวน ${name}`);
                remove.setAttribute('aria-label', `นำ ${name} ออก`);
                quantity.value = 1;
                quantity.addEventListener('input', refreshCart);
                remove.addEventListener('click', () => {
                    lines.delete(key);
                    row.remove();
                    refreshCart();
                    form.querySelector('.orders-add').focus();
                });
                const unitPrice = selections.reduce((price, option) => price + Number(option.dataset.optionPrice), Number(form.dataset.basePrice));
                lines.set(key, { itemId, optionIds, quantity, unitPrice, total: lineTotal });
                list.append(row);
            }

            error.hidden = true;
            refreshCart();
        });
    });

    cart.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (sending || !lines.size || !success.hidden) return;

        pendingPayload ??= {
            request_id: cart.elements.request_id.value,
            items: [...lines.values()].map((line) => ({
                menu_item_id: line.itemId,
                quantity: line.quantity.valueAsNumber,
                option_ids: line.optionIds,
            })),
        };

        sending = true;
        send.disabled = true;
        send.textContent = 'กำลังส่งออเดอร์…';
        lockCart(true);
        error.hidden = true;

        try {
            const response = await fetch(cart.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': cart.elements._token.value,
                },
                body: JSON.stringify(pendingPayload),
                signal: AbortSignal.timeout(15000),
            });
            const result = await response.json();
            if (response.ok) {
                success.textContent = `ส่งออเดอร์ #${result.id} แล้ว · ยอดรวม ${baht.format(result.total_satang / 100)}`;
                success.hidden = false;
                send.hidden = true;
                continueLink.hidden = false;
                success.focus();
            } else if (response.status === 422) {
                pendingPayload = null;
                lockCart(false);
                send.textContent = 'ส่งออเดอร์';
                showError(Object.values(result.errors ?? {}).flat()[0] ?? 'ตรวจรายการอาหารแล้วลองอีกครั้ง');
            } else if ([401, 403, 404, 409, 419].includes(response.status)) {
                send.hidden = true;
                showError(response.status === 404
                    ? 'รอบโต๊ะนี้ใช้สั่งอาหารไม่ได้แล้ว'
                    : (response.status === 409 ? result.message : 'กรุณาเปิดหน้าสั่งอาหารใหม่'));
            } else {
                throw new Error('Order submission could not be verified');
            }
        } catch {
            send.textContent = 'ลองส่งออเดอร์เดิมอีกครั้ง';
            showError('ยังไม่ได้รับผลยืนยัน ลองส่งออเดอร์เดิมอีกครั้ง ระบบจะตรวจการส่งซ้ำให้');
        } finally {
            sending = false;
            send.disabled = false;
        }
    });

    lockCart(false);
}
