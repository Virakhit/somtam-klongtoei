async function requestJson(url, options = {}) {
    const { headers, ...init } = options;
    const response = await fetch(url, {
        ...init,
        headers: { Accept: 'application/json', ...headers },
        cache: 'no-store',
        signal: init.signal ? AbortSignal.any([init.signal, AbortSignal.timeout(6000)]) : AbortSignal.timeout(6000),
    });
    if (!response.ok) throw new Error(String(response.status));

    return response.json();
}

function watch(refresh, interval) {
    window.setInterval(() => { if (!document.hidden) refresh(); }, interval);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
    window.addEventListener('pageshow', () => refresh());
}

function setupServiceCall(form) {
    const button = form.querySelector('button');
    const note = form.querySelector('[data-call-status]');
    const returnLink = form.querySelector('[data-call-return]');
    const after = form.elements.namedItem('after');
    const messages = {
        idle: '',
        pending: 'ส่งคำขอแล้ว กรุณารอพนักงาน',
        acknowledged: 'พนักงานรับเรื่องแล้ว',
        closed: 'รอบโต๊ะนี้ปิดแล้ว',
    };
    let sending = false;
    let polling = false;
    let submission = 0;

    function render({ state, after: marker }, force = false) {
        if (!force && state === form.dataset.state && String(marker ?? '') === after.value) return;
        form.dataset.state = state;
        after.value = marker ?? '';
        note.textContent = messages[state];
        button.disabled = state === 'pending' || state === 'closed';
        returnLink.hidden = state !== 'closed';
    }

    async function refresh() {
        if (sending || polling || form.dataset.state === 'closed') return;
        polling = true;
        const previousSubmission = submission;
        try {
            const result = await requestJson(form.dataset.statusUrl);
            if (submission === previousSubmission) render(result);
        } catch (error) {
            if (error.message === '409' && submission === previousSubmission) render({ state: 'closed' });
        } finally {
            polling = false;
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (sending || button.disabled) return;

        sending = true;
        submission += 1;
        button.setAttribute('aria-disabled', 'true');
        note.textContent = 'กำลังส่งคำขอ…';
        try {
            const result = await requestJson(form.action, { method: 'POST', body: new FormData(form) });
            render(result, true);
        } catch (error) {
            if (error.message === '409') {
                render({ state: 'closed' }, true);
            } else if (error.message === '419' || error.message === '404') {
                note.textContent = 'กรุณาเปิดหน้านี้ใหม่หรือสแกน QR ที่โต๊ะอีกครั้ง';
            } else if (error.message === '429') {
                note.textContent = 'เรียกพนักงานถี่เกินไป กรุณารอสักครู่แล้วลองอีกครั้ง';
            } else {
                note.textContent = 'ยังยืนยันคำขอไม่ได้ กรุณาลองอีกครั้ง';
            }
        } finally {
            sending = false;
            button.removeAttribute('aria-disabled');
        }
    });

    watch(refresh, 8000);
}

function setupFrontAlerts(alerts) {
    const badge = alerts.querySelector('[data-alert-count]');
    const summary = document.getElementById('front-alerts-live');
    const note = alerts.querySelector('[data-alert-note]');
    const retry = alerts.querySelector('[data-alert-retry]');
    const callsList = alerts.querySelector('[data-alert-calls]');
    const ordersList = alerts.querySelector('[data-alert-orders]');
    const callTemplate = alerts.querySelector('[data-call-template]');
    const orderTemplate = alerts.querySelector('[data-order-template]');
    const pending = new Set();
    const bangkokTime = new Intl.DateTimeFormat('th-TH', {
        timeZone: 'Asia/Bangkok', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
    });
    let activeRequest = null;
    let loaded = false;

    function setNote(message, allowRetry = false) {
        note.textContent = message;
        retry.hidden = !allowRetry;
    }

    function renderList(list, items, create) {
        const signature = JSON.stringify(items);
        if (signature === list.dataset.signature) return;
        list.dataset.signature = signature;

        const focused = list.contains(document.activeElement) ? document.activeElement.dataset.alertId : null;
        list.replaceChildren(...items.map(create));
        if (focused) {
            const match = list.querySelector(`[data-alert-id="${focused}"]`);
            (match ?? list.closest('section').querySelector('h3')).focus({ preventScroll: true });
        }
    }

    function render({ orders, calls }) {
        const total = orders.count + calls.length;
        badge.hidden = total === 0;
        badge.textContent = total > 99 ? '99+' : total;
        const message = `ออเดอร์ใหม่ ${orders.count} รายการ โต๊ะเรียกพนักงาน ${calls.length} โต๊ะ`;
        if (summary.textContent !== message) summary.textContent = message;

        alerts.querySelector('[data-call-count]').textContent = calls.length;
        alerts.querySelector('[data-order-count]').textContent = orders.count;
        alerts.querySelector('[data-alert-calls-empty]').hidden = calls.length > 0;
        alerts.querySelector('[data-alert-orders-empty]').hidden = orders.count > 0;
        alerts.querySelector('[data-alert-more]').hidden = orders.count <= orders.items.length;

        renderList(callsList, calls, (call) => {
            const row = callTemplate.content.cloneNode(true);
            row.querySelector('strong').textContent = call.table;
            const time = row.querySelector('time');
            time.dateTime = call.requested_at;
            time.textContent = `เรียก ${bangkokTime.format(new Date(call.requested_at))} น.`;
            const action = row.querySelector('button');
            action.dataset.alertId = call.id;
            action.dataset.acknowledge = call.acknowledge_url;
            action.setAttribute('aria-label', `รับเรื่อง ${call.table}`);
            action.setAttribute('aria-disabled', String(pending.has(String(call.id))));
            action.textContent = pending.has(String(call.id)) ? 'กำลังรับเรื่อง…' : 'รับเรื่อง';
            return row;
        });

        renderList(ordersList, orders.items, (order) => {
            const row = orderTemplate.content.cloneNode(true);
            const link = row.querySelector('a');
            link.href = order.url;
            link.dataset.alertId = order.id;
            row.querySelector('strong').textContent = order.destination;
            row.querySelector('span').textContent = `#${order.id} · ${order.source}`;
            return row;
        });
    }

    async function refresh(force = false) {
        if (activeRequest && !force) return;
        activeRequest?.abort();
        const current = new AbortController();
        activeRequest = current;
        try {
            const data = await requestJson(alerts.dataset.feed, { signal: current.signal });
            if (activeRequest !== current) return;
            render(data);
            if (!loaded || note.textContent) {
                if (document.activeElement === retry) alerts.querySelector('.front-alerts__trigger').focus();
                setNote('');
            }
            loaded = true;
        } catch {
            if (activeRequest === current) setNote('อัปเดตแจ้งเตือนไม่ได้ กรุณาลองอีกครั้ง', true);
        } finally {
            if (activeRequest === current) activeRequest = null;
        }
    }

    callsList.addEventListener('click', async (event) => {
        const action = event.target.closest('[data-acknowledge]');
        if (!action || pending.has(action.dataset.alertId)) return;
        const id = action.dataset.alertId;
        pending.add(id);
        action.setAttribute('aria-disabled', 'true');
        action.textContent = 'กำลังรับเรื่อง…';
        setNote('');
        try {
            const { acknowledged } = await requestJson(action.dataset.acknowledge, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': alerts.dataset.csrf },
            });
            await refresh(true);
            if (retry.hidden) setNote(acknowledged ? 'รับเรื่องแล้ว' : 'รอบโต๊ะนี้ปิดแล้ว');
        } catch {
            setNote('รับเรื่องไม่ได้ กรุณากดรับเรื่องอีกครั้ง');
        } finally {
            pending.delete(id);
            const current = callsList.querySelector(`[data-alert-id="${id}"]`);
            current?.setAttribute('aria-disabled', 'false');
            if (current) current.textContent = 'รับเรื่อง';
        }
    });

    retry.addEventListener('click', () => refresh(true));
    alerts.addEventListener('toggle', () => { if (alerts.open) refresh(); });
    document.addEventListener('click', (event) => { if (!alerts.contains(event.target)) alerts.open = false; });
    watch(refresh, 8000);
    refresh();
}

const callForm = document.querySelector('[data-service-call]');
if (callForm) setupServiceCall(callForm);

const alerts = document.querySelector('[data-front-alerts]');
if (alerts) setupFrontAlerts(alerts);
