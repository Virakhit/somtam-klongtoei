const money = new Intl.NumberFormat('th-TH', {
    style: 'currency', currency: 'THB', minimumFractionDigits: 0, maximumFractionDigits: 2,
});
const baht = (satang) => money.format(satang / 100);

function readSession(key) {
    try {
        return JSON.parse(sessionStorage.getItem(key));
    } catch {
        return null;
    }
}

function writeSession(key, value) {
    try {
        if (value === null) sessionStorage.removeItem(key);
        else sessionStorage.setItem(key, JSON.stringify(value));
    } catch {
        // The current page can still submit when tab storage is unavailable.
    }
}

function message(element, text = '', focus = false) {
    element.textContent = text;
    element.hidden = !text;
    if (text && focus) element.focus();
}

function loadItems(payload) {
    return Array.isArray(payload) && payload.length <= 30 && payload.every((item) =>
        Number.isSafeInteger(item?.menu_item_id) && item.menu_item_id > 0 &&
        Number.isInteger(item.quantity) && item.quantity > 0 && item.quantity <= 99 &&
        Array.isArray(item.option_ids) && item.option_ids.every((id) => Number.isSafeInteger(id) && id > 0)
    ) ? payload : null;
}

function initMenu(root) {
    const find = (selector, within = root) => within.querySelector(selector);
    const findAll = (selector, within = root) => [...within.querySelectorAll(selector)];
    const products = findAll('[data-product]');
    const productById = new Map(products.map((product) => [Number(product.dataset.product), product]));
    const search = find('[data-search]');
    const heading = find('[data-menu-heading]');
    const cartForm = find('[data-cart-form]');
    const cartDialog = find('[data-cart-dialog]');
    const cartList = find('[data-cart-lines]');
    const cartButton = find('[data-open-cart]');
    const cartBar = find('[data-cart-bar]');
    const cartError = find('[data-cart-error]');
    const send = find('[data-submit]');
    const productDialog = find('[data-product-dialog]');
    const productForm = find('[data-product-form]');
    const productBody = find('[data-product-body]');
    const productError = find('[data-product-error]');
    const feedback = find('[data-feedback]');
    const announcement = find('[data-cart-announcement]');
    const attemptKey = 'self-order-attempt:' + root.dataset.round + ':' + root.dataset.attemptScope;
    const draftKey = attemptKey + ':draft';
    const historyUrl = root.dataset.ordersUrl;
    const pickup = root.hasAttribute('data-pickup');
    const lineKey = (itemId, optionIds = []) => JSON.stringify([itemId, optionIds]);
    const lines = new Map();
    const saved = readSession(attemptKey);
    let attempt = typeof saved?.request_id === 'string' && loadItems(saved.items)?.length ? saved : null;
    let category = 'all';
    let selection;
    let productOpener;
    let sending = false;
    let closed = false;

    find('[data-membership-actions]')?.addEventListener('click', (event) => {
        if (!attempt || !event.target.closest('a')) return;
        event.preventDefault();
        openCart();
    });

    function saveAttempt(payload) {
        attempt = payload;
        writeSession(attemptKey, payload);
    }

    function currentItems() {
        return [...lines.values()].map((line) => ({
            menu_item_id: line.itemId, quantity: line.quantity, option_ids: line.optionIds,
            expected_unit_price_satang: line.unitPrice,
        }));
    }

    function newRequestId() {
        const bytes = crypto.getRandomValues(new Uint8Array(16));
        bytes[6] = (bytes[6] & 0x0f) | 0x40;
        bytes[8] = (bytes[8] & 0x3f) | 0x80;
        const hex = [...bytes].map((byte) => byte.toString(16).padStart(2, '0')).join('');
        return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
    }

    function renderMenu() {
        const query = search?.value.trim().toLocaleLowerCase('th') || '';
        let matches = 0;
        for (const product of products) {
            const matchesCategory = category === 'all' || product.dataset.group === category;
            const matchesText = find('.so-product-caption', product).textContent.toLocaleLowerCase('th').includes(query);
            product.hidden = !matchesCategory || !matchesText;
            if (!product.hidden) matches += 1;
        }

        const highlights = find('[data-highlights]');
        if (highlights) highlights.hidden = Boolean(query) || category !== 'all';
        const empty = find('[data-no-results]');
        if (empty) empty.hidden = matches > 0;
        const buttons = findAll('[data-category]');
        for (const button of buttons) {
            button.setAttribute('aria-pressed', String(button.dataset.category === category));
        }

        heading.textContent = query ? 'ผลการค้นหา' :
            category === 'all' ? 'อาหารทั้งหมด' : buttons.find((button) => button.dataset.category === category).textContent;
    }

    function canEdit() {
        return !attempt && !closed;
    }

    function lineFrom(product, options = [], quantity = 1) {
        const optionIds = options.map((option) => Number(option.value)).sort((a, b) => a - b);
        return {
            itemId: Number(product.dataset.product),
            name: find('[data-name]', product).textContent,
            photo: product.dataset.foodPhoto,
            optionIds,
            optionNames: options.map((option) => option.dataset.optionName),
            unitPrice: options.reduce((sum, option) => sum + Number(option.dataset.optionPrice), Number(product.dataset.price)),
            quantity,
        };
    }

    function restoreLines(items) {
        for (const item of items) {
            const product = productById.get(item.menu_item_id);
            if (!product) continue;
            const options = findAll('[data-option-name]', find('[data-product-detail]', product).content);
            const selected = options.filter((option) => item.option_ids.includes(Number(option.value)));
            if (selected.length !== item.option_ids.length) continue;
            const line = lineFrom(product, selected, item.quantity);
            lines.set(lineKey(line.itemId, line.optionIds), line);
        }
    }

    function renderCart() {
        let count = 0;
        let subtotal = 0;
        const active = document.activeElement?.closest('[data-line-key]');
        const activeControl = document.activeElement?.dataset.lineQuantity;
        const activeKey = active?.dataset.lineKey;
        cartList.replaceChildren();

        for (const [key, line] of lines) {
            count += line.quantity;
            subtotal += line.quantity * line.unitPrice;
            const row = find('[data-cart-line]').content.firstElementChild.cloneNode(true);
            row.dataset.lineKey = key;
            if (line.photo) {
                const photo = new Image(54, 54);
                photo.className = 'so-cart-line-photo';
                photo.dataset.linePhoto = '';
                photo.src = line.photo;
                photo.alt = '';
                row.prepend(photo);
            }
            find('[data-line-name]', row).textContent = line.name;
            find('[data-line-options]', row).textContent = line.optionNames.join(' · ');
            find('[data-line-total]', row).textContent = baht(line.quantity * line.unitPrice);
            find('[data-line-count]', row).textContent = line.quantity;
            find('[data-edit-line]', row).setAttribute('aria-label', 'แก้ไข ' + line.name);
            find('[data-remove-line]', row).setAttribute('aria-label', 'เอา ' + line.name + ' ออกจากตะกร้า');

            for (const button of findAll('button', row)) {
                button.disabled = !canEdit() || (button.dataset.lineQuantity === '1' && line.quantity === 99);
                if (button.dataset.lineQuantity) {
                    const action = button.dataset.lineQuantity === '1' ? 'เพิ่ม ' : 'ลด ';
                    button.setAttribute('aria-label', action + line.name);
                }
            }
            cartList.append(row);

            if (key === activeKey && activeControl) {
                const button = find('[data-line-quantity="' + activeControl + '"]', row);
                (button.disabled ? find('[data-edit-line]', row) : button).focus();
            }
        }

        for (const product of products) {
            const quick = find('[data-quick-add]', product);
            const stepper = find('[data-quick-stepper]', product);
            quick.disabled = !canEdit();
            find('[data-details]', product).disabled = !canEdit();
            if (!stepper) continue;
            const quantity = lines.get(lineKey(Number(product.dataset.product)))?.quantity || 0;
            quick.hidden = quantity > 0;
            stepper.hidden = quantity === 0;
            find('[data-quick-count]', stepper).textContent = quantity;
            find('[data-quick-quantity="-1"]', stepper).disabled = !canEdit();
            find('[data-quick-quantity="1"]', stepper).disabled = !canEdit() || quantity === 99;
        }

        const visibleCount = attempt?.items.reduce((sum, item) => sum + item.quantity, 0) ?? count;
        find('[data-cart-count]').textContent = visibleCount;
        find('[data-cart-label]').textContent = attempt ? 'ตรวจผลการสั่ง' : 'ดูตะกร้า';
        find('[data-cart-preview]').textContent = attempt ? '' : baht(subtotal);
        find('[data-cart-total]').textContent = attempt ? 'รอยืนยัน' : baht(subtotal);
        find('[data-cart-empty]').hidden = lines.size > 0 || Boolean(attempt);
        cartBar.hidden = closed || !visibleCount;
        send.disabled = sending || closed || (!lines.size && !attempt);
        send.textContent = sending ? 'กำลังส่งออเดอร์…' : attempt ? 'ตรวจผลการส่งออเดอร์' : 'ยืนยันส่งออเดอร์';
        cartForm.setAttribute('aria-busy', String(sending));
        if (!attempt && !closed) writeSession(draftKey, count ? currentItems() : null);

        if (activeKey && !lines.has(activeKey)) {
            (send.disabled ? find('[data-close-dialog]', cartDialog) : send).focus();
        }
    }

    function updateQuantity(key, line, delta) {
        if (!canEdit()) return;
        const quantity = (lines.get(key)?.quantity || 0) + delta;
        if (quantity > 99) return;
        if (quantity <= 0) lines.delete(key);
        else if (!lines.has(key) && lines.size >= 30) {
            feedback.dataset.tone = 'error';
            message(cartDialog.open ? cartError : feedback, 'เลือกได้สูงสุด 30 รายการต่อออเดอร์', true);
            return;
        } else {
            lines.set(key, { ...line, quantity });
        }
        message(cartError);
        renderCart();
        announcement.textContent = line.name + (quantity > 0 ? ' ในตะกร้า ' + quantity + ' ที่' : ' นำออกจากตะกร้าแล้ว');
    }

    function openProduct(product, opener, editKey = null) {
        if (!canEdit()) return;
        selection = { product, editKey, quantity: lines.get(editKey)?.quantity || 1 };
        productOpener = opener;
        productBody.replaceChildren(find('[data-product-detail]', product).content.cloneNode(true));
        productBody.scrollTop = 0;
        const saved = lines.get(editKey);
        if (saved) {
            for (const option of findAll('[data-option-name]', productBody)) {
                option.checked = saved.optionIds.includes(Number(option.value));
            }
        }
        find('[data-product-action]').textContent = saved ? 'บันทึกรายการ' : 'เพิ่มลงตะกร้า';
        message(productError);
        renderProduct();
        productDialog.showModal();
        (find('input[required]', productBody) ?? find('[data-close-dialog]', productDialog)).focus({ preventScroll: true });
    }

    function productLine() {
        return lineFrom(selection.product, findAll('[data-option-name]:checked', productBody), selection.quantity);
    }

    function renderProduct() {
        const line = productLine();
        find('[data-product-count]').textContent = selection.quantity;
        find('[data-product-quantity="-1"]').disabled = selection.quantity === 1;
        find('[data-product-quantity="1"]').disabled = selection.quantity === 99;
        find('[data-product-total]').textContent = baht(line.unitPrice * selection.quantity);
    }

    function openCart() {
        if (closed || cartDialog.open) return;
        renderCart();
        if (attempt) message(cartError, 'ยังยืนยันไม่ได้ว่าออเดอร์ถึงร้านหรือยัง กดตรวจผลเพื่อส่งคำขอเดิมโดยไม่สร้างออเดอร์ซ้ำ');
        cartDialog.showModal();
        find('[data-close-dialog]', cartDialog).focus({ preventScroll: true });
    }

    function closeRound() {
        closed = true;
        saveAttempt(null);
        lines.clear();
        writeSession(draftKey, null);
        find('[data-closed]').hidden = false;
        if (productDialog.open) productDialog.close();
        if (cartDialog.open) cartDialog.close();
        message(cartError);
        renderCart();
        find('[data-closed-message]').focus();
    }

    async function submitCart(event) {
        event.preventDefault();
        if (closed || sending || (!attempt && !lines.size)) return;

        if (!attempt) {
            saveAttempt({
                request_id: cartForm.elements.request_id.value,
                items: currentItems(),
            });
        }

        sending = true;
        message(cartError);
        renderCart();

        try {
            const response = await fetch(cartForm.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cartForm.elements._token.value },
                body: JSON.stringify(attempt),
                signal: AbortSignal.timeout(15000),
            });
            const thanks = response.headers.get('X-Order-Round-Closed');
            if (!response.ok && thanks) {
                closeRound();
                window.location.replace(thanks);
                return;
            }
            if (response.status === 404 && !pickup) return closeRound();

            if (response.status === 419) {
                message(cartError, 'กรุณารีเฟรชหน้าสั่งอาหาร แล้วกดตรวจผลคำขอเดิม', true);
                return;
            }

            const result = await response.json();
            if (response.status === 422) {
                if (Array.isArray(result.unit_prices_satang)) {
                    attempt.items.forEach((item, index) => {
                        const line = lines.get(lineKey(item.menu_item_id, item.option_ids));
                        if (line) line.unitPrice = result.unit_prices_satang[index];
                    });
                }
                saveAttempt(null);
                message(cartError, Object.values(result.errors ?? {}).flat()[0] || 'ตรวจรายการอาหารแล้วลองอีกครั้ง', true);
                return;
            }
            if (response.status === 409) {
                saveAttempt(null);
                lines.clear();
                cartForm.elements.request_id.value = newRequestId();
                cartDialog.close();
                feedback.dataset.tone = 'error';
                message(feedback, 'ยืนยันผลคำขอเดิมไม่ได้ กรุณาให้พนักงานตรวจออเดอร์ก่อนสั่งซ้ำ', true);
                return;
            }

            if (!response.ok || !Number.isInteger(result.id) || !Number.isInteger(result.total_satang)) {
                throw new Error('Order outcome could not be verified');
            }

            const destination = pickup ? result.status_url : historyUrl;
            if (typeof destination !== 'string' || !destination.startsWith('/') || destination.startsWith('//')) {
                throw new Error('Order status address is unavailable');
            }
            saveAttempt(null);
            lines.clear();
            cartForm.elements.request_id.value = newRequestId();
            cartDialog.close();
            if (!pickup) writeSession('self-order-success:' + historyUrl, { id: result.id });
            window.location.assign(destination);
        } catch {
            message(cartError, 'ยังยืนยันไม่ได้ว่าออเดอร์ถึงร้านหรือยัง กดตรวจผลเพื่อส่งคำขอเดิมโดยไม่สร้างออเดอร์ซ้ำ', true);
        } finally {
            sending = false;
            renderCart();
        }
    }

    search?.addEventListener('input', renderMenu);
    find('[data-clear-search]')?.addEventListener('click', () => {
        category = 'all';
        search.value = '';
        renderMenu();
        search.focus();
    });
    for (const button of findAll('[data-category]')) {
        button.addEventListener('click', () => {
            category = button.dataset.category;
            renderMenu();
        });
    }

    for (const product of products) {
        const quick = find('[data-quick-add]', product);
        const details = find('[data-details]', product);
        details.addEventListener('click', () => openProduct(product, details));
        quick.addEventListener('click', () => {
            if (product.dataset.options === 'true') {
                openProduct(product, quick);
                return;
            }
            const line = lineFrom(product);
            updateQuantity(lineKey(line.itemId), line, 1);
            if (quick.hidden) find('[data-quick-quantity="1"]', product).focus({ preventScroll: true });
        });
        for (const button of findAll('[data-quick-quantity]', product)) {
            button.addEventListener('click', () => {
                const line = lineFrom(product);
                updateQuantity(lineKey(line.itemId), line, Number(button.dataset.quickQuantity));
                if (!quick.hidden) quick.focus({ preventScroll: true });
            });
        }
    }

    cartButton.addEventListener('click', openCart);

    for (const button of findAll('[data-close-dialog]')) {
        button.addEventListener('click', () => button.closest('dialog').close());
    }

    for (const button of findAll('[data-product-quantity]')) {
        button.addEventListener('click', () => {
            selection.quantity += Number(button.dataset.productQuantity);
            renderProduct();
        });
    }
    productForm.addEventListener('invalid', (event) => {
        if (event.target.name !== 'spice') return;
        event.preventDefault();
        const first = find('input[name="spice"]', productBody);
        const error = find('#so-spice-error', productBody);
        error.hidden = false;
        first.setAttribute('aria-describedby', error.id);
        first.focus();
    }, true);
    productBody.addEventListener('change', () => {
        const error = find('#so-spice-error', productBody);
        if (error && find('input[name="spice"]:checked', productBody)) {
            error.hidden = true;
            find('input[name="spice"]', productBody).removeAttribute('aria-describedby');
        }
        message(productError);
        renderProduct();
    });
    productForm.addEventListener('submit', (event) => {
        event.preventDefault();
        if (!canEdit()) return;
        const updated = productLine();
        const key = lineKey(updated.itemId, updated.optionIds);
        const existing = key === selection.editKey ? 0 : lines.get(key)?.quantity || 0;
        if (existing + updated.quantity > 99) {
            message(productError, 'เพิ่มได้สูงสุด 99 ชิ้นต่อรายการ');
            return;
        }
        if (!selection.editKey && !lines.has(key) && lines.size >= 30) {
            message(productError, 'เลือกได้สูงสุด 30 รายการต่อออเดอร์');
            return;
        }
        if (selection.editKey) lines.delete(selection.editKey);
        lines.set(key, { ...updated, quantity: existing + updated.quantity });
        renderCart();
        announcement.textContent = updated.name + ' ในตะกร้า ' + (existing + updated.quantity) + ' ที่';
        productDialog.close();
    });
    productDialog.addEventListener('close', () => {
        if (selection?.editKey && !closed) openCart();
        else if (!closed) productOpener?.focus({ preventScroll: true });
        selection = null;
    });
    cartList.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        const row = button?.closest('[data-line-key]');
        if (!row || !canEdit()) return;
        const key = row.dataset.lineKey;
        const line = lines.get(key);
        if (button.matches('[data-edit-line]')) {
            cartDialog.close();
            openProduct(productById.get(line.itemId), cartButton, key);
        } else if (button.matches('[data-remove-line]')) {
            updateQuantity(key, line, -line.quantity);
        } else {
            updateQuantity(key, line, Number(button.dataset.lineQuantity));
        }
    });
    cartDialog.addEventListener('close', () => {
        if (!productDialog.open && !closed && !cartBar.hidden) cartButton.focus({ preventScroll: true });
    });
    cartForm.addEventListener('submit', submitCart);

    let draft = loadItems(readSession(draftKey));
    if (!attempt && !draft && root.dataset.previousDraftScope) {
        const previousAttemptKey = 'self-order-attempt:' + root.dataset.round + ':' + root.dataset.previousDraftScope;
        if (!readSession(previousAttemptKey)) {
            draft = loadItems(readSession(previousAttemptKey + ':draft'));
            writeSession(previousAttemptKey + ':draft', null);
        }
    }
    restoreLines(attempt?.items ?? draft ?? []);
    renderMenu();
    renderCart();
}

function initHistory(root) {
    const content = root.querySelector('[data-order-history-content]');
    const summary = root.querySelector('[data-history-summary]');
    const promotion = root.querySelector('[data-history-promotion]');
    const total = summary.querySelector('[data-history-total]');
    const toolbar = root.querySelector('[data-history-toolbar]');
    const refresh = root.querySelector('[data-refresh]');
    const refreshLabel = refresh.querySelector('[data-refresh-label]');
    const feedback = root.querySelector('[data-order-success]');
    const feedbackTitle = feedback.querySelector('h2');
    const reference = feedback.querySelector('[data-confirmation-reference]');
    const claim = feedback.querySelector('[data-confirmation-claim]');
    const claimSlot = claim.querySelector('[data-confirmation-form]');
    const continueLink = feedback.querySelector('[data-confirmation-continue]');
    const listHeading = root.querySelector('#so-history-list-heading');
    const error = root.querySelector('[data-history-error]');
    const url = root.dataset.historyUrl;
    const successKey = 'self-order-success:' + url;
    const success = readSession(successKey);
    const orderId = feedback.dataset.orderId || (Number.isSafeInteger(success?.id) ? String(success.id) : '');
    const findOrder = (id) => id ? content.querySelector('#order-' + id) : null;
    let refreshing = false;
    let closed = false;

    function syncClaim(row) {
        const form = row?.querySelector('[data-order-claim]');
        if (!form) {
            if (claim.contains(document.activeElement)) continueLink.focus();
            claimSlot.replaceChildren();
            claim.hidden = true;
        } else if (claimSlot.firstElementChild?.getAttribute('action') === form.getAttribute('action')) {
            claimSlot.firstElementChild.elements._token.value = form.elements._token.value;
        } else {
            const copy = form.cloneNode(true);
            copy.querySelector('button').className = 'so-secondary';
            claimSlot.replaceChildren(copy);
            claim.hidden = false;
        }
    }

    refresh.hidden = false;
    const recent = findOrder(orderId);
    if (recent) {
        feedback.dataset.orderId = orderId;
        reference.textContent = 'ออเดอร์ #' + orderId + ' · ยอดอาหาร ' + recent.dataset.orderAmount;
        syncClaim(recent);
        feedback.hidden = false;
        feedbackTitle.focus();
    }
    writeSession(successKey, null);

    async function refreshOrders(manual = false) {
        if (refreshing || closed) return;
        refreshing = true;
        if (manual) refreshLabel.textContent = 'กำลังอัปเดต…';
        refresh.setAttribute('aria-disabled', 'true');
        content.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {
                headers: { 'X-Order-History-Refresh': '1' },
                cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(8000),
            });
            const thanks = response.headers.get('X-Order-Round-Closed');
            if (!response.ok && thanks) {
                closed = true;
                window.location.replace(thanks);
                return;
            }
            if (response.status === 404) {
                closed = true;
                content.replaceChildren();
                feedback.hidden = true;
                claimSlot.replaceChildren();
                message(error);
                summary.hidden = true;
                toolbar.hidden = true;
                if (promotion) promotion.hidden = true;
                const notice = root.querySelector('[data-history-closed]');
                notice.hidden = false;
                notice.querySelector('[role="alert"]').focus();
                return;
            }
            if (!response.ok) throw new Error('Could not load orders');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const incoming = page.querySelector('[data-order-history-content]');
            const incomingTotal = page.querySelector('[data-history-total]');
            if (!incoming || !incomingTotal) throw new Error('Missing order history');
            const incomingPromotion = page.querySelector('[data-history-promotion]');
            const choice = promotion?.querySelector('select');
            const hasUnsavedChoice = choice && choice.value !== (choice.querySelector('[selected]')?.value ?? '');
            if (promotion && incomingPromotion && !hasUnsavedChoice
                && !promotion.contains(document.activeElement) && !promotion.querySelector('#promotion-error')) {
                const terms = incomingPromotion.querySelector('details');
                if (terms) terms.open = promotion.querySelector('details')?.open ?? false;
                if (incomingPromotion.innerHTML !== promotion.innerHTML) {
                    promotion.replaceChildren(...incomingPromotion.childNodes);
                }
            }
            if (incoming.innerHTML !== content.innerHTML) {
                const active = content.contains(document.activeElement) ? document.activeElement : null;
                const activeOrder = active?.closest('.so-history-order')?.id;
                content.replaceChildren(...incoming.childNodes);
                if (active) {
                    const next = activeOrder && content.querySelector('#' + activeOrder + ' [data-order-claim] button');
                    (next || listHeading).focus({ preventScroll: true });
                }
            }
            if (!feedback.hidden) syncClaim(findOrder(orderId));
            if (incomingTotal.textContent !== total.textContent) total.textContent = incomingTotal.textContent;
            message(error);
        } catch {
            message(error, 'ยังอัปเดตสถานะไม่ได้ กรุณาลองอีกครั้ง');
        } finally {
            refreshing = false;
            if (manual) refreshLabel.textContent = 'อัปเดตสถานะ';
            refresh.removeAttribute('aria-disabled');
            content.setAttribute('aria-busy', 'false');
        }
    }

    refresh.addEventListener('click', () => void refreshOrders(true));
    window.setInterval(() => {
        if (!document.hidden) void refreshOrders();
    }, 8000);
}

const menuRoot = document.querySelector('[data-self-order]');
const historyRoot = document.querySelector('[data-self-order-history]');
if (menuRoot) initMenu(menuRoot);
if (historyRoot) initHistory(historyRoot);
