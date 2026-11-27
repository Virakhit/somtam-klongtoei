(() => {
    const kitchen = document.querySelector('[data-kitchen]');
    const board = kitchen.querySelector('[data-board]');
    const connection = kitchen.querySelector('[data-connection]');
    const lastUpdate = kitchen.querySelector('[data-last-update]');
    const notice = kitchen.querySelector('[data-notice]');
    const activity = kitchen.querySelector('[data-activity]');
    const queueNav = kitchen.querySelector('[data-queue-nav]');
    const refreshButton = kitchen.querySelector('[data-refresh]');
    const soundButton = kitchen.querySelector('[data-sound]');
    const serveDialog = kitchen.querySelector('[data-serve-dialog]');
    const confirmServed = serveDialog.querySelector('[data-confirm-served]');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const AudioContext = window.AudioContext || window.webkitAudioContext;
    const clockFormat = new Intl.DateTimeFormat('th-TH', { timeZone: 'Asia/Bangkok', timeStyle: 'short' });
    const lanes = new Map(Array.from(board.querySelectorAll('[data-lane]'), lane => [lane.dataset.lane, lane]));

    let tickets = readTickets(board);
    let boardMarkup = board.innerHTML.trim();
    let clockOffset = 0;
    let refreshInFlight;
    let saving = false;
    let servingId;
    let audio;
    let soundOn = false;

    const connectionMessages = {
        online: 'เชื่อมต่อแล้ว',
        offline: 'ขาดการเชื่อมต่อ แสดงคิวล่าสุดและพักการเปลี่ยนสถานะ',
        restricted: 'เข้าใช้งานจอครัวไม่ได้ กลับหลังร้านเพื่อเข้าสู่ระบบหรือตรวจสิทธิ์',
    };

    function readTickets(root) {
        return new Map(Array.from(root.querySelectorAll('[data-order-id]'), ticket => [
            ticket.dataset.orderId, { node: ticket, markup: ticket.outerHTML, status: ticket.dataset.status },
        ]));
    }

    function updateWaits() {
        const now = Date.now() + clockOffset;
        board.querySelectorAll('[data-wait-start]').forEach(wait => {
            const minutes = Math.max(0, Math.floor((now - Number(wait.dataset.waitStart) * 1000) / 60000));
            const elapsed = minutes === 0 ? 'ต่ำกว่า 1 นาที' : minutes >= 60
                ? `${Math.floor(minutes / 60)} ชม. ${minutes % 60} นาที`
                : `${minutes} นาที`;
            const label = wait.querySelector('[data-wait]');
            if (label.textContent !== elapsed) label.textContent = elapsed;
            wait.hidden = false;
        });
    }

    function syncClock(serverDate) {
        const serverTime = Number.isFinite(serverDate) ? serverDate : Date.now();
        const stamp = lastUpdate.querySelector('time');
        clockOffset = serverTime - Date.now();
        stamp.dateTime = new Date(serverTime).toISOString();
        stamp.textContent = clockFormat.format(serverTime);
        lastUpdate.hidden = false;
        updateWaits();
    }

    function tell(message, kind = 'default') {
        notice.dataset.kind = kind;
        notice.textContent = message;
    }

    function updateControls() {
        const canAdvance = connection.dataset.state === 'online' && !saving;
        board.querySelectorAll('[data-next-status]').forEach(button => {
            button.disabled = !canAdvance || button.hasAttribute('data-stock-blocked');
        });
        confirmServed.disabled = !canAdvance;
        refreshButton.disabled = saving;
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

            return {
                status: response.status,
                data: response.ok || response.status === 422 ? await response.json() : null,
                serverDate: Date.parse(response.headers.get('Date')),
            };
        } finally {
            window.clearTimeout(timeout);
        }
    }

    function restrictAccess() {
        const moveFocus = board.contains(document.activeElement) || serveDialog.open;
        if (serveDialog.open) serveDialog.close('cancel');
        for (const { node } of tickets.values()) node.remove();
        for (const name of lanes.keys()) updateQueueCount(name, 0);
        board.hidden = queueNav.hidden = lastUpdate.hidden = true;
        boardMarkup = '';
        tickets = new Map();
        activity.textContent = '';
        tell('');
        setConnection('restricted');
        if (moveFocus) kitchen.querySelector('[data-back-office]').focus();
    }

    function reportChanges(incoming, localChange) {
        if (board.hidden) return;

        const arrivals = [...incoming.keys()].filter(id => !tickets.has(id));
        const expectedStatus = localChange?.status === 'served' ? null : localChange?.status;
        const otherChanges = [...tickets].filter(([id, previous]) => {
            const currentStatus = incoming.get(id)?.status ?? null;

            return currentStatus !== previous.status && !(id === localChange?.id && currentStatus === expectedStatus);
        });

        const messages = [];
        if (arrivals.length) {
            messages.push(`มีออเดอร์ใหม่ ${arrivals.length} รายการ`);
            playAlert();
        }
        if (otherChanges.length) messages.push(`อัปเดตคิวจากจออื่น ${otherChanges.length} ออเดอร์แล้ว`);
        if (messages.length) activity.textContent = messages.join(' · ');
    }

    function updateQueueCount(name, count) {
        const lane = lanes.get(name);
        const value = String(count);
        const countLabel = lane.querySelector('[data-lane-count]');
        const jumpCount = queueNav.querySelector(`[data-queue-link="${name}"] [data-queue-count]`);
        if (countLabel.textContent !== value) countLabel.textContent = value;
        if (jumpCount.textContent !== value) jumpCount.textContent = value;
        lane.querySelector('[data-lane-empty]').hidden = count > 0;
    }

    function reconcileLane(incomingLane, incoming) {
        const name = incomingLane.dataset.lane;
        const list = lanes.get(name).querySelector('[data-lane-tickets]');
        const orderNodes = incomingLane.querySelectorAll('[data-order-id]');
        let anchor = list.firstElementChild;

        for (const orderNode of orderNodes) {
            const id = orderNode.dataset.orderId;
            const updated = incoming.get(id);
            const existing = tickets.get(id);
            if (existing?.markup === updated.markup) updated.node = existing.node;
            if (updated.node !== anchor) list.insertBefore(updated.node, anchor);
            anchor = updated.node.nextElementSibling;
        }
        updateQueueCount(name, orderNodes.length);
    }

    function applyBoard(html, localChange) {
        if (html === boardMarkup) return;

        const active = document.activeElement;
        const activeLane = board.contains(active) ? active.closest('[data-lane]') : null;
        const template = document.createElement('template');
        template.innerHTML = html;

        const incoming = readTickets(template.content);
        reportChanges(incoming, localChange);
        for (const [id, previous] of tickets) {
            if (incoming.get(id)?.markup !== previous.markup) previous.node.remove();
        }
        template.content.querySelectorAll('[data-lane]').forEach(lane => reconcileLane(lane, incoming));
        tickets = incoming;
        boardMarkup = html;
        board.hidden = queueNav.hidden = false;

        if (serveDialog.open && tickets.get(servingId)?.status !== 'ready') {
            serveDialog.close('cancel');
            document.getElementById('kitchen-ready').focus();
        } else if (activeLane && !active.isConnected) {
            activeLane.querySelector('h2').focus();
        }
    }

    async function loadBoard(localChange) {
        try {
            const { status, data, serverDate } = await requestJson(kitchen.dataset.snapshotUrl);
            if ([401, 403, 419].includes(status)) {
                restrictAccess();
                return false;
            }

            if (!navigator.onLine || typeof data?.html !== 'string') throw new Error('Snapshot unavailable');
            applyBoard(data.html.trim(), localChange);
            syncClock(serverDate);
            setConnection('online');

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
            });
        }

        return refreshInFlight;
    }

    async function advance(button) {
        const ticket = button.closest('[data-order-id]');
        const { orderId: id, updateUrl } = ticket.dataset;
        const status = button.dataset.nextStatus;
        const lane = ticket.closest('[data-lane]').dataset.lane;
        const restoreFocus = document.activeElement === button;
        const buttonText = button.textContent;
        saving = true;
        button.textContent = 'กำลังบันทึก…';
        button.setAttribute('aria-busy', 'true');
        updateControls();

        try {
            await refreshInFlight;
            if (connection.dataset.state !== 'online') return;

            tell(`กำลังบันทึกออเดอร์ #${id}`);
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
                const loaded = await refresh({ id, status: null });
                if (connection.dataset.state !== 'restricted') {
                    tell(`ออเดอร์ #${id} เปลี่ยนสถานะหรือรอบโต๊ะปิดแล้ว${loaded ? ' โหลดคิวล่าสุดแล้ว' : ''}`, 'warning');
                }
                return;
            }

            if (result.status === 422 && result.data?.errors?.stock?.[0]) {
                tell(result.data.errors.stock[0], 'warning');
                await refresh();
                return;
            }

            if (typeof result.data?.changed !== 'boolean') throw new Error('Update outcome unavailable');

            tell(result.data.changed
                ? (status === 'served' ? `ออเดอร์ #${id} เสิร์ฟแล้ว` : `บันทึกออเดอร์ #${id} แล้ว`)
                : `ออเดอร์ #${id} อัปเดตจากจออื่นแล้ว`);
            await refresh({ id, status });
        } catch {
            tell(`ยังยืนยันผลออเดอร์ #${id} ไม่ได้ ตรวจสถานะล่าสุดก่อนกดอีกครั้ง`, 'warning');
            await refresh({ id, status });
        } finally {
            button.textContent = buttonText;
            button.removeAttribute('aria-busy');
            saving = false;
            updateControls();
            if (restoreFocus && document.activeElement === document.body) {
                const focusTarget = button.isConnected && !button.disabled ? button : document.getElementById(`kitchen-${lane}`);
                if (!board.hidden) focusTarget.focus();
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
            soundButton.textContent = soundOn ? 'เสียงออเดอร์ เปิด' : 'เสียงออเดอร์ ปิด';
            playAlert();
        } catch {
            tell('เปิดเสียงแจ้งเตือนไม่ได้ กรุณาลองอีกครั้ง', 'warning');
        } finally {
            soundButton.disabled = false;
        }
    });

    board.addEventListener('click', event => {
        const button = event.target.closest('[data-next-status]');
        if (!button || button.disabled || saving) return;

        if (button.dataset.nextStatus === 'served') {
            const ticket = button.closest('[data-order-id]');
            servingId = ticket.dataset.orderId;
            const tableName = ticket.querySelector('[data-table-name]').textContent;
            serveDialog.querySelector('[data-serve-order]').textContent = `${tableName} · ออเดอร์ #${servingId}`;
            serveDialog.returnValue = '';
            serveDialog.showModal();
        } else {
            void advance(button);
        }
    });

    serveDialog.addEventListener('close', () => {
        const button = tickets.get(servingId)?.node.querySelector('[data-next-status="served"]');
        servingId = null;
        if (serveDialog.returnValue === 'served' && button && !button.disabled && !saving) void advance(button);
    });

    function refreshWhileVisible() {
        if (!document.hidden && !saving && connection.dataset.state !== 'restricted') void refresh();
    }

    refreshButton.addEventListener('click', async () => {
        if (refreshButton.hasAttribute('aria-busy')) return;
        const label = refreshButton.textContent;
        refreshButton.setAttribute('aria-busy', 'true');
        refreshButton.textContent = 'กำลังโหลดคิว…';
        try {
            await refresh();
        } finally {
            refreshButton.textContent = label;
            refreshButton.removeAttribute('aria-busy');
        }
    });
    window.addEventListener('online', refreshWhileVisible);
    window.addEventListener('offline', () => {
        if (connection.dataset.state !== 'restricted') setConnection('offline');
    });
    document.addEventListener('visibilitychange', refreshWhileVisible);
    window.setInterval(() => {
        if (!document.hidden) updateWaits();
        refreshWhileVisible();
    }, 4000);
    updateWaits();
    void refresh();
})();
