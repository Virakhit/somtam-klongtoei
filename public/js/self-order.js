const root = document.querySelector('[data-self-order]');
const find = (selector, within = root) => within.querySelector(selector);
const findAll = (selector, within = root) => [...within.querySelectorAll(selector)];
const products = findAll('[data-product]');
const productById = new Map(products.map((product) => [Number(product.dataset.product), product]));
const categoryFirst = root.dataset.categoryFirst === 'true';
const search = find('[data-search]');
const heading = find('[data-menu-heading]');
const cartForm = find('[data-cart-form]');
const cartDialog = find('[data-cart-dialog]');
const cartList = find('[data-cart-lines]');
const cartButton = find('[data-open-cart]');
const cartError = find('[data-cart-error]');
const send = find('[data-submit]');
const productDialog = find('[data-product-dialog]');
const productForm = find('[data-product-form]');
const productBody = find('[data-product-body]');
const productError = find('[data-product-error]');
const history = find('[data-history]');
const historyError = find('[data-history-error]');
const feedback = find('[data-feedback]');
const storageKey = 'self-order-attempt:' + root.dataset.round + ':' + root.dataset.attemptScope;
const money = new Intl.NumberFormat('th-TH', {
    style: 'currency', currency: 'THB', minimumFractionDigits: 0, maximumFractionDigits: 2,
});
const baht = (satang) => money.format(satang / 100);
const lineKey = (itemId, optionIds = []) => JSON.stringify([itemId, optionIds]);
const lines = new Map();
let category = categoryFirst ? 'home' : 'all';
let view = 'menu';
let selection;
let productOpener;
let cartOpener;
let attempt = loadAttempt();
let sending = false;
let closed = false;
let refreshing = false;
let lastHistory = '';

function saveAttempt(payload) {
    attempt = payload;
    try {
        if (payload) sessionStorage.setItem(storageKey, JSON.stringify(payload));
        else sessionStorage.removeItem(storageKey);
    } catch {
        // The exact attempt stays in memory when browser storage is unavailable.
    }
}

function loadAttempt() {
    try {
        const payload = JSON.parse(sessionStorage.getItem(storageKey));
        if (typeof payload?.request_id === 'string' && Array.isArray(payload.items) && payload.items.every((item) =>
            Number.isInteger(item.menu_item_id) && Number.isInteger(item.quantity) &&
            Array.isArray(item.option_ids) && item.option_ids.every(Number.isInteger)
        )) return payload;
    } catch {
        // An unavailable or invalid saved attempt does not stop ordinary ordering.
    }
    return null;
}

function newRequestId() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = [...bytes].map((byte) => byte.toString(16).padStart(2, '0')).join('');
    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
}

function message(element, text = '', focus = false) {
    element.textContent = text;
    element.hidden = !text;
    if (text && focus) element.focus();
}

function renderMenu(moveFocus = false) {
    const query = search?.value.trim().toLocaleLowerCase('th') || '';
    const home = category === 'home' && !query;
    const show = home || query ? 'all' : category;
    const categories = find('[data-categories]');

    if (categories) categories.hidden = !home;
    if (search && categoryFirst) find('[data-switcher]').hidden = home;
    find('[data-products]').hidden = home;
    find('[data-category="home"]').hidden = !categoryFirst || home;
    find('.so-section-heading [data-category="all"]').hidden = !home;

    let matches = 0;
    for (const product of products) {
        const matchesCategory = show === 'all' || product.dataset.group === show;
        const matchesText = find('.so-product-caption', product).textContent.toLocaleLowerCase('th').includes(query);
        product.hidden = !matchesCategory || !matchesText;
        if (!product.hidden) matches += 1;
    }

    const empty = find('[data-no-results]');
    if (empty) empty.hidden = home || matches > 0;
    const categoryButton = findAll('[data-switcher] button').find((button) => button.dataset.category === show);
    for (const button of findAll('[data-switcher] button')) {
        button.setAttribute('aria-pressed', String(button === categoryButton && !query));
    }

    heading.textContent = query ? 'ผลการค้นหา' : home ? 'เลือกหมวดอาหาร' :
        show === 'all' ? 'เมนูอาหาร' : categoryButton.textContent;
    if (moveFocus) {
        heading.focus({ preventScroll: true });
        window.scrollTo(0, 0);
    }
}

function canEdit() {
    return !attempt && !closed;
}

function lineFrom(product, options = [], quantity = 1) {
    const optionIds = options.map((option) => Number(option.value)).sort((a, b) => a - b);
    return {
        itemId: Number(product.dataset.product),
        name: find('[data-name]', product).textContent,
        optionIds,
        optionNames: options.map((option) => option.dataset.optionName),
        unitPrice: options.reduce((sum, option) => sum + Number(option.dataset.optionPrice), Number(product.dataset.price)),
        quantity,
    };
}

function restoreLines(payload) {
    for (const item of payload.items) {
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
        find('[data-line-name]', row).textContent = line.name;
        find('[data-line-options]', row).textContent = line.optionNames.join(' · ');
        find('[data-line-total]', row).textContent = baht(line.quantity * line.unitPrice);
        find('[data-line-count]', row).textContent = line.quantity;
        find('[data-edit-line]', row).setAttribute('aria-label', 'แก้ไข ' + line.name);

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
    find('[data-cart-preview]').textContent = attempt ? 'ตรวจผล' : baht(subtotal);
    find('[data-cart-total]').textContent = attempt ? 'รอยืนยัน' : baht(subtotal);
    find('[data-cart-empty]').hidden = lines.size > 0 || Boolean(attempt);
    cartButton.hidden = closed || !visibleCount;
    if (!cartButton.hidden) keepCartInView();
    send.disabled = sending || closed || (!lines.size && !attempt);
    send.textContent = sending ? 'กำลังส่งออเดอร์…' : attempt ? 'ตรวจผลการส่งออเดอร์' : 'ส่งออเดอร์';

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
        message(feedback, 'เลือกได้สูงสุด 30 รายการต่อออเดอร์', true);
        return;
    } else {
        lines.set(key, { ...line, quantity });
    }
    message(cartError);
    renderCart();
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
    find('[data-close-dialog]', productDialog).focus();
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

function openCart(opener = cartButton) {
    if (closed) return;
    cartOpener = opener;
    renderCart();
    if (attempt) message(cartError, 'ยังไม่ได้รับผลยืนยัน กดตรวจผลเพื่อส่งคำขอเดิมอีกครั้ง ระบบจะตรวจรายการซ้ำให้');
    cartDialog.showModal();
    find('[data-close-dialog]', cartDialog).focus();
}

function closeRound() {
    closed = true;
    saveAttempt(null);
    lines.clear();
    history.replaceChildren();
    find('[data-closed]').hidden = false;
    find('.so-navigation a').hidden = true;
    find('[data-refresh]').disabled = true;
    if (productDialog.open) productDialog.close();
    if (cartDialog.open) cartDialog.close();
    message(cartError);
    renderCart();
}

async function refreshOrders() {
    if (refreshing || closed || view !== 'orders') return;
    refreshing = true;
    history.setAttribute('aria-busy', 'true');
    message(historyError);

    try {
        const response = await fetch(root.dataset.ordersUrl, {
            cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(8000),
        });
        if (response.status === 404) return closeRound();
        if (!response.ok) throw new Error('Could not load orders');
        const markup = await response.text();
        if (markup !== lastHistory && !closed) {
            history.innerHTML = markup;
            lastHistory = markup;
        }
    } catch {
        message(historyError, 'ยังอัปเดตสถานะไม่ได้ ลองกดอัปเดตสถานะอีกครั้ง');
    } finally {
        refreshing = false;
        history.setAttribute('aria-busy', 'false');
    }
}

function showView(next, moveFocus = true) {
    view = next;
    for (const tab of findAll('[data-view]')) tab.setAttribute('aria-pressed', String(tab.dataset.view === next));
    for (const panel of findAll('[data-panel]')) panel.hidden = panel.dataset.panel !== next;
    if (moveFocus) {
        find('h1', find('[data-panel="' + next + '"]')).focus({ preventScroll: true });
        window.scrollTo(0, 0);
    }
    if (next === 'orders') void refreshOrders();
}

async function submitCart(event) {
    event.preventDefault();
    if (closed || sending || (!attempt && !lines.size)) return;

    if (!attempt) {
        saveAttempt({
            request_id: cartForm.elements.request_id.value,
            items: [...lines.values()].map((line) => ({
                menu_item_id: line.itemId, quantity: line.quantity, option_ids: line.optionIds,
            })),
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
        if (response.status === 404) return closeRound();

        if (response.status === 419) {
            message(cartError, 'กรุณารีเฟรชหน้าสั่งอาหาร แล้วกดตรวจผลคำขอเดิม', true);
            return;
        }

        const result = await response.json();
        if (response.status === 422) {
            saveAttempt(null);
            message(cartError, Object.values(result.errors ?? {}).flat()[0] || 'ตรวจรายการอาหารแล้วลองอีกครั้ง', true);
            return;
        }
        if (response.status === 409) {
            saveAttempt(null);
            lines.clear();
            cartForm.elements.request_id.value = newRequestId();
            cartDialog.close();
            showView('orders');
            feedback.dataset.tone = 'error';
            message(feedback, 'ยืนยันผลคำขอเดิมไม่ได้ กรุณาให้พนักงานตรวจออเดอร์ก่อนสั่งซ้ำ', true);
            return;
        }

        if (!response.ok || !Number.isInteger(result.id) || !Number.isInteger(result.total_satang)) {
            throw new Error('Order outcome could not be verified');
        }

        saveAttempt(null);
        lines.clear();
        cartForm.elements.request_id.value = newRequestId();
        cartDialog.close();
        showView('orders');
        delete feedback.dataset.tone;
        message(feedback, 'ส่งออเดอร์ #' + result.id + ' แล้ว · ยอดรวม ' + baht(result.total_satang), true);
    } catch {
        message(cartError, 'ยังไม่ได้รับผลยืนยัน กดตรวจผลเพื่อส่งคำขอเดิมอีกครั้ง ระบบจะตรวจรายการซ้ำให้', true);
    } finally {
        sending = false;
        renderCart();
    }
}

search?.addEventListener('input', () => renderMenu());
for (const button of findAll('[data-category]')) {
    button.addEventListener('click', () => {
        category = button.dataset.category;
        if (search) search.value = '';
        renderMenu(true);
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

for (const button of findAll('[data-view]')) {
    button.addEventListener('click', () => showView(button.dataset.view));
}
find('[data-refresh]').addEventListener('click', refreshOrders);
window.setInterval(() => { if (!document.hidden) void refreshOrders(); }, 8000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) void refreshOrders(); });

for (const button of findAll('[data-close-dialog]')) {
    button.addEventListener('click', () => button.closest('dialog').close());
}

for (const button of findAll('[data-product-quantity]')) {
    button.addEventListener('click', () => {
        selection.quantity += Number(button.dataset.productQuantity);
        renderProduct();
    });
}
productBody.addEventListener('change', () => {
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
    } else {
        updateQuantity(key, line, Number(button.dataset.lineQuantity));
    }
});
cartDialog.addEventListener('close', () => {
    if (!productDialog.open && !closed && view === 'menu' && !cartButton.hidden) cartOpener?.focus({ preventScroll: true });
});
cartForm.addEventListener('submit', submitCart);

let cartPosition;
let drag;
let suppressClick = false;

function keepCartInView() {
    if (!cartPosition || cartButton.hidden) return;
    const maxX = Math.max(12, document.documentElement.clientWidth - cartButton.offsetWidth - 12);
    const maxY = Math.max(12, window.innerHeight - cartButton.offsetHeight - 12);
    cartPosition.x = Math.min(maxX, Math.max(12, cartPosition.x));
    cartPosition.y = Math.min(maxY, Math.max(12, cartPosition.y));
    cartButton.style.left = cartPosition.x + 'px';
    cartButton.style.top = cartPosition.y + 'px';
}
cartButton.addEventListener('pointerdown', (event) => {
    if (!event.isPrimary || event.button !== 0) return;
    const { left, top } = cartButton.getBoundingClientRect();
    suppressClick = false;
    drag = { pointer: event.pointerId, startX: event.clientX, startY: event.clientY, left, top };
    cartButton.setPointerCapture(event.pointerId);
});
cartButton.addEventListener('pointermove', (event) => {
    if (event.pointerId !== drag?.pointer) return;
    const x = event.clientX - drag.startX;
    const y = event.clientY - drag.startY;
    if (!suppressClick && Math.hypot(x, y) < 8) return;
    suppressClick = true;
    cartPosition = { x: drag.left + x, y: drag.top + y };
    keepCartInView();
});
cartButton.addEventListener('lostpointercapture', () => { drag = null; });
cartButton.addEventListener('click', (event) => {
    if (!suppressClick || event.detail === 0) openCart();
    suppressClick = false;
});
window.addEventListener('resize', keepCartInView);

if (attempt) {
    restoreLines(attempt);
    showView('orders', false);
}
renderMenu();
renderCart();
