const pickupPage = document.querySelector('[data-pickup-status]');

if (pickupPage) {
    const label = pickupPage.querySelector('[data-pickup-label]');
    const offline = pickupPage.querySelector('[data-pickup-offline]');
    const total = pickupPage.querySelector('[data-pickup-total]');
    const totalLabel = total?.querySelector('[data-pickup-total-label]');
    const totalAmount = total?.querySelector('[data-pickup-amount]');
    const formatBaht = new Intl.NumberFormat('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const finished = () => ['served', 'cancelled'].includes(pickupPage.dataset.pickupStatus);
    const pollInterval = 8000;
    let nextPollAt = Date.now() + pollInterval;
    let timer;
    let loading = false;

    const schedule = () => {
        window.clearTimeout(timer);
        if (document.hidden || loading || finished()) return;
        const delay = Math.max(0, nextPollAt - Date.now());
        timer = window.setTimeout(refresh, Math.min(delay, 2_147_483_647));
    };

    const refresh = async () => {
        if (document.hidden || loading || finished() || Date.now() < nextPollAt) {
            schedule();
            return;
        }
        loading = true;
        let delay = pollInterval;
        try {
            const response = await fetch(pickupPage.dataset.statusUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: AbortSignal.timeout(7000),
            });
            if (response.status === 429) {
                const retryAfter = response.headers.get('Retry-After')?.trim() ?? '';
                const retryDelay = /^\d+$/.test(retryAfter) ? Number(retryAfter) * 1000 : Date.parse(retryAfter) - Date.now();
                if (Number.isFinite(retryDelay)) delay = Math.max(pollInterval, retryDelay);
            }
            if (!response.ok) throw new Error('Pickup status unavailable');
            const data = await response.json();
            pickupPage.dataset.pickupStatus = data.status;
            if (label.textContent !== data.label) label.textContent = data.label;
            if (total && data.total_satang !== undefined) {
                total.hidden = data.total_satang === null;
                if (!total.hidden) {
                    totalLabel.textContent = data.status === 'served' ? 'ยอดที่ชำระ' : 'ยอดที่ต้องชำระ';
                    totalAmount.textContent = `${formatBaht.format(data.total_satang / 100)} บาท`;
                }
            }
            for (const item of data.items ?? []) {
                const row = pickupPage.querySelector(`[data-pickup-item="${item.id}"]`);
                if (!row) continue;
                row.querySelector('[data-pickup-quantity]').textContent = item.charged_quantity;
                row.querySelector('[data-pickup-line-amount]').textContent = `${formatBaht.format(item.charged_total_satang / 100)} บาท`;
                const removed = row.querySelector('[data-pickup-removed]');
                removed.hidden = item.cancelled_quantity === 0;
                removed.textContent = `ตัดออก ${item.cancelled_quantity} จาก ${row.dataset.orderedQuantity}`;
            }
            offline.hidden = true;
        } catch {
            offline.hidden = false;
        } finally {
            loading = false;
            nextPollAt = Date.now() + delay;
            schedule();
        }
    };

    schedule();
    document.addEventListener('visibilitychange', schedule);
}
