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
            link.hidden = !latestUrl;
            notification.classList.toggle('orders-live--active', Boolean(latestUrl));
        } catch {
            // Keep the last visible count until the next successful poll.
        } finally {
            refreshing = false;
        }
    };

    window.setInterval(refreshOrders, 8000);
    document.addEventListener('visibilitychange', refreshOrders);
}

const queue = document.querySelector('[data-order-queue]');
const compactOrders = window.matchMedia('(max-width: 940px)');

if (queue) {
    const picker = queue.querySelector('[data-round-picker]');
    const setRoundPicker = () => { picker.open = !compactOrders.matches; };
    setRoundPicker();
    compactOrders.addEventListener('change', setRoundPicker);

    const cancelDialog = queue.querySelector('[data-cancel-dialog]');
    let cancellationForm = null;

    queue.querySelectorAll('[data-cancel-order]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form === cancellationForm) return;
            if (!cancelDialog?.showModal) {
                if (!window.confirm('ยืนยันการยกเลิกออเดอร์นี้หรือไม่?')) event.preventDefault();
                return;
            }

            event.preventDefault();
            cancellationForm = form;
            cancelDialog.returnValue = '';
            cancelDialog.querySelector('[data-cancel-number]').textContent = form.dataset.cancelOrder;
            cancelDialog.showModal();
        });
    });
    cancelDialog?.addEventListener('close', () => {
        if (cancelDialog.returnValue === 'cancel') cancellationForm?.requestSubmit();
        cancellationForm = null;
    });

    const refreshKey = 'orders-last-status';
    try {
        const message = sessionStorage.getItem(refreshKey);
        sessionStorage.removeItem(refreshKey);
        if (message) {
            const notice = document.createElement('p');
            notice.className = 'orders-notice orders-notice--success';
            notice.setAttribute('role', 'status');
            notice.textContent = message;
            queue.querySelector('.orders-queue-heading').after(notice);
        }
    } catch {
        // Reload still displays the current order state when storage is unavailable.
    }

    const hash = window.location.hash;
    if (/^#order-\d+$/.test(hash)) document.getElementById(hash.slice(1))?.focus();

    queue.querySelectorAll('[data-advance-order]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            const button = event.submitter;
            if (!button) return;
            event.preventDefault();
            if (button.disabled) return;

            const ticket = form.closest('.orders-queue-ticket');
            const error = ticket.querySelector('[data-order-action-error]');
            const message = error.querySelector('[data-order-action-message]');
            const label = button.textContent.trim();
            const body = new FormData(form, button);
            error.hidden = true;
            button.disabled = true;
            button.textContent = 'กำลังอัปเดต…';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body,
                    headers: { Accept: 'application/json' },
                    signal: AbortSignal.timeout(10000),
                });
                if (response.ok) {
                    try {
                        const title = ticket.querySelector('h3').textContent;
                        sessionStorage.setItem(refreshKey, title + ' · ' + button.dataset.nextLabel);
                    } catch {
                        // The current state is still available after reloading.
                    }
                    history.replaceState(history.state, '', '#' + ticket.id);
                    window.location.reload();
                    return;
                }
                const validation = response.status === 422 ? await response.json() : null;
                message.textContent = validation?.errors?.stock?.[0] ?? (response.status === 409
                    ? 'สถานะออเดอร์หรือรอบโต๊ะเปลี่ยนแล้ว กรุณาโหลดคิวใหม่'
                    : 'อัปเดตสถานะไม่สำเร็จ กรุณาโหลดคิวใหม่แล้วลองอีกครั้ง');
            } catch {
                message.textContent = 'ยังไม่ได้รับผลยืนยัน กรุณาโหลดคิวใหม่เพื่อตรวจสถานะ';
            }

            button.textContent = label;
            button.disabled = false;
            error.hidden = false;
            error.focus();
        });
    });
    queue.querySelectorAll('[data-order-refresh]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            history.replaceState(history.state, '', link.href);
            window.location.reload();
        });
    });
}

function initializePosFilters(pos) {
    const filters = pos.querySelector('[data-pos-filter]');
    const search = filters.querySelector('[data-menu-search]');
    const categories = filters.querySelector('.orders-pos-categories');
    const forms = [...pos.querySelectorAll('[data-menu-item]')];
    const blank = pos.querySelector('[data-menu-empty]');
    const count = pos.querySelector('[data-menu-count]');
    const normalize = (value) => value.normalize('NFC').trim().toLocaleLowerCase('th');

    const filter = () => {
        const term = normalize(search.value);
        const activeCategory = categories?.querySelector(':checked')?.value ?? '';
        let visible = 0;
        for (const form of forms) {
            form.hidden = (activeCategory && form.dataset.category !== activeCategory)
                || (term && !normalize(form.dataset.searchText).includes(term));
            if (!form.hidden) visible++;
        }
        blank.hidden = visible > 0;
        count.textContent = 'พบ ' + visible + ' เมนู';
    };

    search.addEventListener('input', filter);
    categories?.addEventListener('change', filter);
    blank.querySelector('[data-clear-filter]').addEventListener('click', () => {
        search.value = '';
        if (categories) categories.querySelector('input').checked = true;
        filter();
        search.focus();
    });
    filters.hidden = false;
    filter();
}

const compose = document.querySelector('[data-order-compose]');
const cart = compose?.querySelector('[data-order-cart]');

if (cart) {
    const pos = compose.hasAttribute('data-mobile-pos');
    const lines = new Map();
    const template = compose.querySelector('[data-cart-line]');
    const list = cart.querySelector('[data-cart-lines]');
    const empty = cart.querySelector('[data-cart-empty]');
    const counts = compose.querySelectorAll('[data-cart-count]');
    const totals = compose.querySelectorAll('[data-cart-total]');
    const error = cart.querySelector('[data-cart-error]');
    const success = cart.querySelector('[data-cart-success]');
    const send = cart.querySelector('[data-send-order]');
    const continueLink = cart.querySelector('[data-order-continue]');
    const reviewTrigger = compose.querySelector('[data-review-trigger]');
    const reviewBack = cart.querySelector('[data-review-back]');
    const addButtons = compose.querySelectorAll('.orders-add');
    const baht = new Intl.NumberFormat('th-TH', { style: 'currency', currency: 'THB' });
    let pendingPayload = null;
    let sending = false;
    let locked = false;
    let lineSerial = 0;
    let lastAddButton = null;
    let catalogScroll = 0;
    let warnBeforeUnload = false;

    const showError = (message, items = {}) => {
        const errorText = error.querySelector('[data-cart-error-text]') ?? error;
        const errorLinks = error.querySelector('[data-cart-error-links]');
        errorText.textContent = message;
        errorLinks?.replaceChildren();

        if (errorLinks) {
            const orderedLines = [...lines.values()];
            for (const [field, messages] of Object.entries(items)) {
                const index = field.match(/^items\.(\d+)\./)?.[1];
                const line = orderedLines[index];
                if (!line || !line.error.hidden) continue;

                line.error.textContent = messages[0];
                line.error.hidden = false;
                line.row.setAttribute('aria-describedby', line.error.id);
                const item = document.createElement('li');
                const link = document.createElement('a');
                link.href = '#' + line.row.id;
                link.textContent = line.name;
                link.addEventListener('click', (event) => {
                    event.preventDefault();
                    line.row.focus();
                });
                item.append(link);
                errorLinks.append(item);
            }
        }
        error.hidden = false;
        error.focus();
    };

    const beforeUnload = (event) => {
        event.preventDefault();
        event.returnValue = '';
    };
    const setExitWarning = (enabled) => {
        if (warnBeforeUnload === enabled) return;
        warnBeforeUnload = enabled;
        if (enabled) window.addEventListener('beforeunload', beforeUnload);
        else window.removeEventListener('beforeunload', beforeUnload);
    };

    const refreshCart = () => {
        let units = 0;
        let satang = 0;
        for (const line of lines.values()) {
            const quantity = line.quantity.valueAsNumber;
            if (line.stepButtons.length) {
                line.stepButtons[0].disabled = locked || quantity <= 1;
                line.stepButtons[1].disabled = locked || quantity >= 99;
            }
            const valid = line.quantity.validity.valid;
            const lineTotal = valid ? quantity * line.unitPrice : 0;
            if (valid) units += quantity;
            satang += lineTotal;
            line.total.textContent = valid ? baht.format(lineTotal / 100) : '–';
        }
        counts.forEach((count) => { count.textContent = units; });
        totals.forEach((total) => { total.textContent = baht.format(satang / 100); });
        empty.hidden = lines.size > 0;
        send.disabled = sending || lines.size === 0;
        if (reviewTrigger) reviewTrigger.disabled = lines.size === 0;
        if (pos) setExitWarning(lines.size > 0 && success.hidden);
    };

    const lockCart = (value) => {
        locked = value;
        if (reviewBack) reviewBack.disabled = value;
        addButtons.forEach((button) => { button.disabled = value; });
        list.querySelectorAll('input, button').forEach((control) => { control.disabled = value; });
        if (pos) compose.querySelectorAll('[data-pos-options] input, [data-pos-options] select').forEach((control) => { control.disabled = value; });
        refreshCart();
    };

    if (pos) {
        initializePosFilters(compose);
        const dock = compose.querySelector('[data-cart-dock]');
        const heading = cart.querySelector('[data-cart-heading]');

        const syncReview = (moveFocus) => {
            if (!compactOrders.matches) {
                delete compose.dataset.reviewing;
                return;
            }

            const reviewing = window.location.hash === '#order-cart' || pendingPayload !== null;
            const wasReviewing = compose.dataset.reviewing === 'true';
            compose.dataset.reviewing = String(reviewing);
            if (!moveFocus || wasReviewing === reviewing) return;

            if (reviewing) {
                window.scrollTo(0, 0);
                heading.focus({ preventScroll: true });
            } else {
                window.requestAnimationFrame(() => {
                    window.scrollTo(0, catalogScroll);
                    const target = lastAddButton && !lastAddButton.closest('form').hidden && !lastAddButton.disabled
                        ? lastAddButton
                        : compose.querySelector('[data-menu-search]');
                    target.focus({ preventScroll: true });
                });
            }
        };

        reviewTrigger.addEventListener('click', () => {
            catalogScroll = window.scrollY;
            history.pushState({ ...history.state, posCart: true }, '', '#order-cart');
            syncReview(true);
        });
        reviewBack.addEventListener('click', () => {
            if (history.state?.posCart) {
                history.back();
            } else {
                history.replaceState(history.state, '', window.location.pathname + window.location.search);
                syncReview(true);
            }
        });
        window.addEventListener('hashchange', () => syncReview(true));
        compactOrders.addEventListener('change', () => syncReview(false));
        dock.hidden = false;
        reviewBack.hidden = false;
        syncReview(false);

        compose.querySelector('[data-pos-return]').addEventListener('click', (event) => {
            if (!warnBeforeUnload || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            if (!window.confirm('กลับหน้าคิวออเดอร์และออกจากตะกร้านี้ใช่ไหม?')) {
                event.preventDefault();
                return;
            }
            setExitWarning(false);
        });
    }

    compose.querySelectorAll('[data-menu-item]').forEach((form) => {
        const spice = form.querySelector('select[name="spice"]');
        const menuFeedback = form.querySelector('[data-menu-feedback]');
        const showAddError = (message) => {
            if (menuFeedback) {
                menuFeedback.textContent = message;
                menuFeedback.hidden = false;
            } else {
                showError(message);
            }
        };

        if (pos && spice) {
            spice.addEventListener('invalid', () => { spice.setCustomValidity('เลือกระดับความเผ็ดก่อนเพิ่มลงตะกร้า'); });
            spice.addEventListener('change', () => { spice.setCustomValidity(''); });
        }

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
                    showAddError('เพิ่มได้สูงสุด 99 ชิ้นต่อรายการ');
                    return;
                }
                existing.quantity.value = (existing.quantity.valueAsNumber || 0) + 1;
            } else {
                if (lines.size === 30) {
                    showAddError('เลือกได้สูงสุด 30 รายการต่อออเดอร์');
                    return;
                }

                const row = template.content.firstElementChild.cloneNode(true);
                const name = form.querySelector('[data-menu-name]').textContent;
                const quantity = row.querySelector('input');
                const lineTotal = row.querySelector('[data-line-total]');
                const remove = row.querySelector('[data-remove-line]');
                const stepButtons = [...row.querySelectorAll('[data-quantity-step]')];
                const lineError = row.querySelector('[data-line-error]');
                row.querySelector('[data-line-name]').textContent = name;
                row.querySelector('[data-line-options]').textContent = selections.map((option) => option.dataset.optionName).join(' · ');
                quantity.setAttribute('aria-label', `จำนวน ${name}`);
                remove.setAttribute('aria-label', `นำ ${name} ออก`);
                quantity.value = 1;
                if (lineError) {
                    row.id = 'pos-item-' + ++lineSerial;
                    row.tabIndex = -1;
                    lineError.id = row.id + '-error';
                }
                stepButtons.forEach((button) => {
                    const step = Number(button.dataset.quantityStep);
                    button.setAttribute('aria-label', (step < 0 ? 'ลดจำนวน ' : 'เพิ่มจำนวน ') + name);
                    button.addEventListener('click', () => {
                        const previous = quantity.valueAsNumber;
                        quantity.value = Number.isFinite(previous) ? Math.min(99, Math.max(1, previous + step)) : 1;
                        refreshCart();
                        if (button.disabled) quantity.focus();
                    });
                });
                quantity.addEventListener('input', refreshCart);
                remove.addEventListener('click', () => {
                    const nextRow = row.nextElementSibling ?? row.previousElementSibling;
                    lines.delete(key);
                    row.remove();
                    refreshCart();
                    if (pos) {
                        const goBack = cart.querySelector('[data-review-back]');
                        const focusTarget = nextRow?.querySelector('input')
                            ?? (compactOrders.matches ? goBack : form.querySelector('.orders-add'));
                        focusTarget.focus();
                        if (lineError && !lineError.hidden) {
                            const remainingErrors = [...lines.values()].some((line) => !line.error.hidden);
                            error.querySelector('a[href="#' + row.id + '"]')?.parentElement.remove();
                            if (!remainingErrors) error.hidden = true;
                        }
                    } else {
                        form.querySelector('.orders-add').focus();
                    }
                });
                const unitPrice = selections.reduce((price, option) => price + Number(option.dataset.optionPrice), Number(form.dataset.basePrice));
                lines.set(key, { itemId, optionIds, quantity, unitPrice, total: lineTotal, stepButtons, row, name, error: lineError });
                list.append(row);
            }

            if (!pos) error.hidden = true;
            if (menuFeedback) menuFeedback.hidden = true;
            refreshCart();
            if (pos) {
                const name = form.querySelector('[data-menu-name]').textContent;
                const active = lines.get(key);
                lastAddButton = form.querySelector('.orders-add');
                const label = lastAddButton.querySelector('[data-add-label]');
                const feedback = compose.querySelector('[data-add-feedback]');
                const original = label.dataset.original ?? label.textContent;
                label.dataset.original = original;
                label.textContent = 'เพิ่มแล้ว ' + active.quantity.value;
                feedback.textContent = 'เพิ่ม ' + name + ' แล้ว ตะกร้ามี ' + counts[0].textContent + ' ชิ้น';
                window.clearTimeout(label.feedbackTimer);
                label.feedbackTimer = window.setTimeout(() => { label.textContent = original; }, 1400);
            }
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
                expected_unit_price_satang: line.unitPrice,
            })),
        };

        sending = true;
        send.disabled = true;
        send.textContent = 'กำลังส่งออเดอร์…';
        cart.setAttribute('aria-busy', 'true');
        lockCart(true);
        error.hidden = true;
        for (const line of lines.values()) {
            if (!line.error) continue;
            line.error.hidden = true;
            line.row.removeAttribute('aria-describedby');
        }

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
                if (pos) {
                    setExitWarning(false);
                    reviewBack.hidden = true;
                    cart.querySelector('[data-cart-total-label]').textContent = 'ยอดรวมที่บันทึก';
                    totals.forEach((total) => { total.textContent = baht.format(result.total_satang / 100); });
                }
                success.focus();
            } else if (response.status === 422) {
                if (Array.isArray(result.unit_prices_satang)) {
                    [...lines.values()].forEach((line, index) => { line.unitPrice = result.unit_prices_satang[index]; });
                }
                pendingPayload = null;
                lockCart(false);
                if (pos && compose.dataset.reviewing === 'true' && window.location.hash !== '#order-cart') {
                    history.replaceState(history.state, '', '#order-cart');
                }
                send.textContent = 'ส่งออเดอร์';
                const fields = result.errors ?? {};
                showError(Object.values(fields).flat()[0] ?? 'ตรวจรายการอาหารแล้วลองอีกครั้ง', fields);
            } else if ([401, 403, 404, 409, 419].includes(response.status)) {
                send.hidden = true;
                if (pos) {
                    setExitWarning(false);
                    reviewBack.hidden = true;
                    continueLink.hidden = false;
                }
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
            cart.removeAttribute('aria-busy');
        }
    });

    lockCart(false);
}
