const panel = document.querySelector('[data-system-alerts]');
if (panel) {
    const endpoint = panel.querySelector('a').href;
    const status = panel.querySelector('[data-latest-error]');

    async function refresh() {
        try {
            if (document.hidden) return;

            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
                mode: 'same-origin',
                redirect: 'error',
                cache: 'no-store',
            });
            if (response.status === 401 || response.status === 403) {
                panel.remove();
                return;
            }
            if (!response.ok) throw new Error();

            const { alerts } = await response.json();
            const latest = alerts[0];
            const message = latest
                ? `พบข้อผิดพลาดล่าสุดใน${latest.category} เมื่อ ${latest.occurred_at} (เวลาไทย)`
                : 'ยังไม่มีข้อผิดพลาดของระบบ';
            if (status.textContent !== message) status.textContent = message;
        } catch {
            status.textContent = 'อ่านรายการแจ้งเตือนไม่ได้ในขณะนี้';
        } finally {
            if (panel.isConnected) window.setTimeout(refresh, 30000);
        }
    }

    refresh();
}
