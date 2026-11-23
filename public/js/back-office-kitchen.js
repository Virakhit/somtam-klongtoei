(() => {
    const kitchen = document.querySelector('[data-kitchen]');
    const board = kitchen.querySelector('[data-board]');
    const connection = kitchen.querySelector('[data-connection]');
    const notice = kitchen.querySelector('[data-notice]');
    const refreshButton = kitchen.querySelector('[data-refresh]');
    const soundButton = kitchen.querySelector('[data-sound]');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const AudioContext = window.AudioContext || window.webkitAudioContext;

    let previousOrders = readOrders(board);
    let boardMarkup = board.innerHTML.trim();
    let refreshInFlight;
    let saving = false;
    let audio;
    let soundOn = false;

    const connectionMessages = {
        online: 'เชื่อมต่อแล้ว',
        offline: 'ขาดการเชื่อมต่อ กำลังแสดงคิวล่าสุดที่โหลดได้',
        restricted: 'เข้าใช้งานจอครัวไม่ได้ กรุณากลับหลังร้านเพื่อตรวจสอบบัญชี',
    };

    function readOrders(root) {
        return new Map(Array.from(root.querySelectorAll('[data-order-id]'), ticket => [
            ticket.dataset.orderId, ticket.dataset.status,
        ]));
    }

    function updateControls() {
        const canAdvance = connection.dataset.state === 'online' && !saving;
        board.querySelectorAll('[data-next-status]').forEach(button => { button.disabled = !canAdvance; });
        refreshButton.disabled = saving || Boolean(refreshInFlight);
    }

    function setConnection(state) {
        if (connection.dataset.state !== state) {
            connection.dataset.state = state;
            connection.textContent = connectionMessages[state];
        }
        updateControls();
    }

    async function requestJson(url, { headers, ...options } = {}) {
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 8000);

        try {
            const response = await fetch(url, {
                ...options,
                cache: 'no-store',
                headers: { Accept: 'application/json', ...headers },
                signal: controller.signal,
            });

            return { status: response.status, data: response.ok ? await response.json() : null };
        } finally {
            window.clearTimeout(timeout);
        }
    }

    function restrictAccess() {
        board.replaceChildren();
        boardMarkup = '';
        previousOrders = null;
        notice.textContent = '';
        setConnection('restricted');
    }

    function reportChanges(currentOrders, localChange) {
        if (!previousOrders) return;

        const arrivals = [...currentOrders.keys()].filter(id => !previousOrders.has(id));
        const expectedStatus = localChange?.status === 'served' ? null : localChange?.status;
        const otherChanges = [...previousOrders].filter(([id, previousStatus]) => {
            const currentStatus = currentOrders.get(id) ?? null;

            return currentStatus !== previousStatus && !(id === localChange?.id && currentStatus === expectedStatus);
        });

        const messages = [];
        if (arrivals.length) {
            messages.push(`มีออเดอร์ใหม่ ${arrivals.length} รายการ`);
            playAlert();
        }
        if (otherChanges.length) messages.push(`อัปเดตคิวจากจออื่น ${otherChanges.length} ออเดอร์แล้ว`);
        if (messages.length) notice.textContent = messages.join(' · ');
    }

    function applyBoard(html, localChange) {
        if (html === boardMarkup) {
            setConnection('online');
            return;
        }

        const active = document.activeElement;
        const activeTicket = active.closest('[data-order-id]');
        const activeLane = board.contains(active) ? active.closest('[data-lane]') : null;
        const template = document.createElement('template');
        template.innerHTML = html;

        const currentOrders = readOrders(template.content);
        reportChanges(currentOrders, localChange);
        previousOrders = currentOrders;
        boardMarkup = html;
        board.replaceChildren(template.content);
        setConnection('online');

        if (activeLane) {
            const sameTicket = activeTicket && currentOrders.get(activeTicket.dataset.orderId) === activeTicket.dataset.status;
            const focusTarget = sameTicket
                ? document.getElementById(activeTicket.id).querySelector('[data-next-status]')
                : document.getElementById(`kitchen-${activeLane.dataset.lane}`);

            focusTarget?.focus({ preventScroll: true });
        }
    }

    async function loadBoard(localChange) {
        try {
            const { status, data } = await requestJson(kitchen.dataset.snapshotUrl);
            if ([401, 403, 419].includes(status)) {
                restrictAccess();
                return false;
            }

            if (!navigator.onLine || typeof data?.html !== 'string') throw new Error('Snapshot unavailable');
            applyBoard(data.html.trim(), localChange);

            return true;
        } catch {
            setConnection('offline');
            return false;
        }
    }

    function refresh(localChange) {
        if (!refreshInFlight) {
            refreshInFlight = loadBoard(localChange).finally(() => {
                refreshInFlight = null;
                updateControls();
            });
            updateControls();
        }

        return refreshInFlight;
    }

    async function advance(button) {
        const ticket = button.closest('[data-order-id]');
        const { orderId: id, updateUrl } = ticket.dataset;
        const status = button.dataset.nextStatus;
        const lane = ticket.closest('[data-lane]').dataset.lane;
        const restoreFocus = document.activeElement === button;
        saving = true;
        updateControls();

        try {
            await refreshInFlight;
            if (connection.dataset.state !== 'online') return;

            notice.textContent = `กำลังบันทึกออเดอร์ #${id}`;
            const result = await requestJson(updateUrl, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ status }),
            });

            if ([401, 403, 419].includes(result.status)) {
                restrictAccess();
                return;
            }

            if (result.status === 409) {
                notice.textContent = `ออเดอร์ #${id} เปลี่ยนสถานะหรือรอบโต๊ะปิดแล้ว กำลังโหลดคิวล่าสุด`;
                await refresh({ id, status: null });
                return;
            }

            if (typeof result.data?.changed !== 'boolean') throw new Error('Update outcome unavailable');

            notice.textContent = result.data.changed
                ? `บันทึกออเดอร์ #${id} แล้ว`
                : `ออเดอร์ #${id} อัปเดตจากจออื่นแล้ว`;
            await refresh({ id, status });
        } catch {
            notice.textContent = `ยังยืนยันผลออเดอร์ #${id} ไม่ได้ ตรวจสถานะล่าสุดก่อนกดอีกครั้ง`;
            await refresh({ id, status });
        } finally {
            saving = false;
            updateControls();
            if (restoreFocus && document.activeElement === document.body) {
                document.getElementById(`kitchen-${lane}`)?.focus({ preventScroll: true });
            }
        }
    }

    function playAlert() {
        if (!soundOn || audio.state !== 'running') return;

        [740, 988].forEach((frequency, index) => {
            const pulse = audio.createOscillator();
            const volume = audio.createGain();
            const start = audio.currentTime + index * .16;
            pulse.frequency.value = frequency;
            volume.gain.setValueAtTime(.13, start);
            volume.gain.exponentialRampToValueAtTime(.001, start + .14);
            pulse.connect(volume);
            volume.connect(audio.destination);
            pulse.start(start);
            pulse.stop(start + .14);
        });
    }

    soundButton.disabled = !AudioContext;
    soundButton.addEventListener('click', async () => {
        soundButton.disabled = true;

        try {
            if (!soundOn) {
                audio ??= new AudioContext();
                await audio.resume();
            }
            soundOn = !soundOn;
            soundButton.setAttribute('aria-pressed', String(soundOn));
            soundButton.textContent = soundOn ? 'ปิดเสียงแจ้งเตือน' : 'เปิดเสียงแจ้งเตือน';
            playAlert();
        } catch {
            notice.textContent = 'เปิดเสียงแจ้งเตือนไม่ได้ กรุณาลองอีกครั้ง';
        } finally {
            soundButton.disabled = false;
        }
    });

    board.addEventListener('click', event => {
        const button = event.target.closest('[data-next-status]');
        if (button && !button.disabled && !saving) void advance(button);
    });

    function refreshWhileVisible() {
        if (!document.hidden && !saving && connection.dataset.state !== 'restricted') void refresh();
    }

    refreshButton.addEventListener('click', () => void refresh());
    window.addEventListener('online', refreshWhileVisible);
    window.addEventListener('offline', () => {
        if (connection.dataset.state !== 'restricted') setConnection('offline');
    });
    document.addEventListener('visibilitychange', refreshWhileVisible);
    window.setInterval(refreshWhileVisible, 4000);
    void refresh();
})();
