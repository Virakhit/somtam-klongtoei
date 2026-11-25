const pickupPage = document.querySelector('[data-pickup-status]');

if (pickupPage) {
    const label = pickupPage.querySelector('[data-pickup-label]');
    const offline = pickupPage.querySelector('[data-pickup-offline]');
    const finished = () => ['served', 'cancelled'].includes(pickupPage.dataset.pickupStatus);
    let loading = false;

    const refresh = async () => {
        if (document.hidden || loading || finished()) return;
        loading = true;
        try {
            const response = await fetch(pickupPage.dataset.statusUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: AbortSignal.timeout(7000),
            });
            if (!response.ok) throw new Error('Pickup status unavailable');
            const data = await response.json();
            pickupPage.dataset.pickupStatus = data.status;
            if (label.textContent !== data.label) label.textContent = data.label;
            offline.hidden = true;
            if (finished()) window.clearInterval(interval);
        } catch {
            offline.hidden = false;
        } finally {
            loading = false;
        }
    };

    const interval = finished() ? null : window.setInterval(refresh, 8000);
    document.addEventListener('visibilitychange', refresh);
}
