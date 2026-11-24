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
            panel.dataset.alertTone = latest ? 'recent' : 'clear';
            if (status.textContent !== message) status.textContent = message;
        } catch {
            delete panel.dataset.alertTone;
            status.textContent = 'อ่านรายการแจ้งเตือนไม่ได้ในขณะนี้';
        } finally {
            if (panel.isConnected) window.setTimeout(refresh, 30000);
        }
    }

    refresh();
}


(() => {
    const page = document.querySelector('[data-alerts-page]');
    if (!page) return;

    const find = (selector) => page.querySelector(selector);
    const form = find('[data-alerts-refresh]');
    const update = find('[data-alerts-update]');
    const updateLabel = find('[data-alerts-update-label]');
    const checked = find('[data-alerts-checked]');
    const checkedTime = find('[data-alerts-checked-time]');
    const feedback = find('[data-alerts-feedback]');
    const announcement = find('[data-alerts-announcement]');
    const filters = find('[data-alerts-filters]');
    const category = find('[data-alerts-category]');
    const sort = find('[data-alerts-sort]');
    const count = find('[data-alerts-count]');
    const table = find('[data-alerts-table]');
    const tbody = find('[data-alerts-rows]');
    const rowTemplate = find('[data-alerts-row-template]').content.querySelector('tr');
    const actions = new Map([...page.querySelectorAll('[data-alerts-action]')].map((template) => [
        template.dataset.alertsAction, template.content,
    ]));
    const states = [...page.querySelectorAll('[data-alerts-state]')];
    const pagination = find('[data-alerts-pagination]');
    const pageNumber = find('[data-alerts-page-number]');
    const previous = find('[data-alerts-previous]');
    const next = find('[data-alerts-next]');
    const allowed = new Set([...category.options].map((option) => option.value).filter(Boolean));
    const thaiTime = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Bangkok', day: '2-digit', month: '2-digit', year: 'numeric',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
    });
    const pageSize = 8;
    let entries = [...tbody.rows].map((row) => normalize(row.dataset.alertCategory, row.dataset.alertTime));
    let visibleKey = JSON.stringify(entries);
    let hasLoaded = page.dataset.loaded === 'true';
    let refreshing = false;
    let restricted = false;
    let currentPage = 1;

    const savedView = history.state?.systemAlerts;
    if (allowed.has(savedView?.category)) category.value = savedView.category;
    if (savedView?.sort === 'oldest') sort.value = savedView.sort;
    if (Number.isInteger(savedView?.page) && savedView.page >= 1) currentPage = savedView.page;

    function normalize(label, occurredAt) {
        const match = typeof occurredAt === 'string' && /^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}:\d{2}:\d{2})$/.exec(occurredAt);
        if (!allowed.has(label) || !match) throw new Error('Invalid alert');
        const [, day, month, year, clock] = match;
        return { label, clock, date: day + '/' + month + '/' + year, iso: year + '-' + month + '-' + day + 'T' + clock + '+07:00' };
    }

    function renderRow(entry) {
        const row = rowTemplate.cloneNode(true);
        row.dataset.alertCategory = entry.label;
        row.querySelector('[data-alerts-row-category]').textContent = entry.label;
        row.querySelector('[data-alerts-row-time]').dateTime = entry.iso;
        row.querySelector('[data-alerts-clock]').textContent = entry.clock;
        row.querySelector('[data-alerts-date]').textContent = entry.date;
        if (actions.has(entry.label)) {
            row.querySelector('[data-alerts-row-action]').replaceChildren(actions.get(entry.label).cloneNode(true));
        }
        return row;
    }

    function render() {
        const selected = category.value;
        const filtered = entries.filter((entry) => !selected || entry.label === selected);
        const direction = sort.value === 'newest' ? -1 : 1;
        filtered.sort((left, right) => direction * left.iso.localeCompare(right.iso));

        const pageCount = Math.max(1, Math.ceil(filtered.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const offset = (currentPage - 1) * pageSize;
        const rows = filtered.slice(offset, offset + pageSize);
        const state = restricted ? 'restricted' : !hasLoaded ? 'unavailable' : !entries.length ? 'empty' : 'filtered';
        const active = document.activeElement;
        const focusedRow = tbody.contains(active) && active.closest('tr');
        const key = JSON.stringify(rows);

        if (key !== visibleKey) {
            tbody.replaceChildren(...rows.map(renderRow));
            visibleKey = key;
            if (focusedRow) {
                const matching = [...tbody.rows].find((row) => row.dataset.alertCategory === focusedRow.dataset.alertCategory);
                (matching?.querySelector('a') ?? find('#alerts-list-heading')).focus();
            }
        }

        filters.hidden = !hasLoaded || !entries.length;
        table.hidden = !rows.length;
        for (const element of states) element.hidden = rows.length > 0 || element.dataset.alertsState !== state;

        count.textContent = !hasLoaded ? '' : pageCount === 1
            ? filtered.length + ' รายการ'
            : 'แสดง ' + (offset + 1) + '–' + Math.min(offset + pageSize, filtered.length) + ' จาก ' + filtered.length + ' รายการ';

        pagination.hidden = pageCount <= 1;
        pageNumber.textContent = 'หน้า ' + currentPage + ' จาก ' + pageCount;
        previous.disabled = currentPage === 1;
        next.disabled = currentPage === pageCount;
        if ((filters.contains(active) && filters.hidden) || (pagination.contains(active) && pagination.hidden)) {
            find('#alerts-list-heading').focus();
        } else if (pagination.contains(active) && active.disabled) {
            pageNumber.focus({ preventScroll: true });
        }
    }

    function announce(message) {
        announcement.textContent = message;
    }

    function showFeedback(message, tone = 'neutral') {
        feedback.hidden = !message;
        feedback.dataset.tone = tone;
        feedback.textContent = message;
    }

    function saveView() {
        history.replaceState({ ...history.state, systemAlerts: { category: category.value, sort: sort.value, page: currentPage } }, '');
    }

    function filterChanged() {
        currentPage = 1;
        render();
        saveView();
        announce('ผลการกรอง ' + count.textContent);
    }

    category.addEventListener('change', filterChanged);
    sort.addEventListener('change', () => {
        currentPage = 1;
        render();
        saveView();
        announce('เรียงตามเวลา ' + sort.selectedOptions[0].textContent);
    });
    find('[data-alerts-reset]').addEventListener('click', () => {
        category.value = '';
        filterChanged();
        category.focus();
    });
    for (const [button, direction] of [[previous, -1], [next, 1]]) {
        button.addEventListener('click', () => {
            currentPage += direction;
            render();
            saveView();
            announce(pageNumber.textContent + ' · ' + count.textContent);
        });
    }

    async function refresh(manual = false) {
        if (refreshing || restricted || (!manual && document.hidden)) return;

        refreshing = true;
        update.setAttribute('aria-disabled', 'true');
        updateLabel.textContent = 'กำลังอัปเดต…';
        table.setAttribute('aria-busy', 'true');
        if (manual) announce('กำลังอัปเดตรายการ');

        try {
            const response = await fetch(page.dataset.endpoint, {
                headers: { Accept: 'application/json' },
                mode: 'same-origin',
                redirect: 'error',
                cache: 'no-store',
                signal: AbortSignal.timeout(10000),
            });

            if (response.status === 401 || response.status === 403) {
                restricted = true;
                hasLoaded = false;
                entries = [];
                checked.hidden = true;
                checkedTime.textContent = '';
                checkedTime.removeAttribute('datetime');
                showFeedback('');
                const reason = response.status === 401
                    ? 'เซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่'
                    : 'บัญชีนี้ไม่มีสิทธิ์ดูรายการแล้ว กรุณากลับหน้าหลังร้าน';
                find('[data-alerts-restricted-reason]').textContent = reason;
                render();
                announce(reason);
                return;
            }

            if (!response.ok) throw new Error('Could not refresh alerts');
            const { alerts } = await response.json();
            if (!Array.isArray(alerts)) throw new Error('Invalid alert feed');

            const updated = alerts.map((alert) => normalize(alert.category, alert.occurred_at));
            const changed = JSON.stringify(entries) !== JSON.stringify(updated);
            const recovering = !hasLoaded || feedback.dataset.tone === 'warning';
            entries = updated;
            hasLoaded = true;
            const responseTime = Date.parse(response.headers.get('Date'));
            const refreshedAt = new Date(Number.isNaN(responseTime) ? Date.now() : responseTime);
            checkedTime.textContent = thaiTime.format(refreshedAt).replace(',', '');
            checkedTime.dateTime = refreshedAt.toISOString();
            checked.hidden = false;
            render();

            if (manual || changed || recovering) {
                const message = (manual || recovering ? 'อัปเดตรายการแล้ว' : 'รายการแจ้งเตือนมีการเปลี่ยนแปลง')
                    + ' · ' + entries.length + ' รายการ';
                showFeedback(message, 'success');
                announce(message);
            }
        } catch {
            const message = hasLoaded
                ? 'อัปเดตไม่สำเร็จ กำลังแสดงข้อมูลที่โหลดได้ล่าสุด กดอัปเดตรายการเพื่อลองอีกครั้ง'
                : 'อัปเดตไม่สำเร็จ กดอัปเดตรายการเพื่อลองอีกครั้ง';
            if (manual || feedback.textContent !== message) announce(message);
            showFeedback(message, 'warning');
        } finally {
            refreshing = false;
            table.setAttribute('aria-busy', 'false');
            update.removeAttribute('aria-disabled');
            updateLabel.textContent = restricted ? 'เปิดหน้าใหม่' : 'อัปเดตรายการ';
        }
    }

    form.addEventListener('submit', (event) => {
        if (restricted) return;
        event.preventDefault();
        void refresh(true);
    });
    window.setInterval(() => { void refresh(); }, 30000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) void refresh();
    });

    render();
})();
