document.addEventListener('DOMContentLoaded', () => {
    const live = document.querySelector('[data-support-live]');
    if (!live) return;
    const inbox = live.dataset.supportLive === 'inbox';
    const connection = document.getElementById('support-live-status');
    const list = document.getElementById('support-messages');
    const composer = live.querySelector('[data-support-composer]');
    const field = composer?.elements.message;
    const send = composer?.querySelector('button[type="submit"]');
    const sendStatus = document.getElementById('support-send-status');
    const status = document.getElementById('support-status');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const config = JSON.parse(document.getElementById('support-live-config').textContent);
    const date = new Intl.DateTimeFormat('vi-VN', {
        timeZone: 'Asia/Ho_Chi_Minh', hour: '2-digit', minute: '2-digit', second: '2-digit',
        day: '2-digit', month: '2-digit', year: 'numeric', hourCycle: 'h23',
    });
    let socketReady = false, refreshing = false, queued = false, stopped = false;
    let timer, lastInboxHtml;
    let cursor = list?.lastElementChild?.dataset.id || '0';
    const known = new Set(Array.from(list?.children || [], row => row.dataset.id));
    if (list) list.scrollTop = list.scrollHeight;

    function connectionLabel() {
        connection.hidden = true;
    }

    function append(message, forceScroll = false) {
        const id = String(message.id);
        if (known.has(id)) return;
        known.add(id);
        const atEnd = list.scrollHeight - list.scrollTop - list.clientHeight < 40;
        const row = document.createElement('li');
        row.dataset.id = id;
        row.classList.toggle('is-shop', message.role === 'admin');
        const author = document.createElement('strong');
        author.textContent = message.role === 'admin' ? 'Cửa hàng' : 'Khách';
        const body = document.createElement('p');
        body.textContent = message.body;
        const time = document.createElement('time');
        time.dateTime = message.created_at;
        const parts = Object.fromEntries(date.formatToParts(new Date(message.created_at)).map(({type, value}) => [type, value]));
        time.textContent = [parts.hour, parts.minute, parts.second].join(':') + ' · ' + [parts.day, parts.month, parts.year].join('/');
        time.title = time.textContent;
        row.append(author, time, body);
        const next = Array.from(list.children).find(item => BigInt(item.dataset.id) > BigInt(id));
        list.insertBefore(row, next || null);
        if (list.children.length > 150) {
            const first = list.firstElementChild;
            known.delete(first.dataset.id);
            first.remove();
        }
        if (atEnd || forceScroll) list.scrollTop = list.scrollHeight;
    }

    function setResolved(resolved) {
        if (!status) return;
        const label = resolved ? 'Đã xử lý' : 'Đang hỗ trợ';
        const closeCase = document.getElementById('support-resolve-form');
        if (closeCase) closeCase.hidden = resolved;
        if (status.textContent.trim() !== label) status.textContent = label;
        status.classList.toggle('badge-green', resolved);
        status.classList.toggle('badge-yellow', !resolved);
    }

    function schedule(wait) {
        clearTimeout(timer);
        if (!stopped && !document.hidden) {
            timer = setTimeout(refresh, wait ?? (socketReady ? 20000 : inbox ? 5000 : 2500));
        }
    }

    async function refresh() {
        if (stopped || document.hidden) return;
        clearTimeout(timer);
        if (refreshing) { queued = true; return; }
        refreshing = true;
        let next;
        try {
            const url = new URL(inbox ? location.href : live.dataset.supportPoll, location.origin);
            if (!inbox) url.searchParams.set('after', cursor);
            const response = await fetch(url, {
                cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(8000),
                headers: inbox ? { 'X-Support-Refresh': '1' } : { Accept: 'application/json' },
            });
            if ([401, 403, 404, 419].includes(response.status)) {
                stopped = true;
                connection.hidden = false;
                connection.textContent = 'Không còn quyền xem. Hãy tải lại trang.';
                return;
            }
            if (!response.ok) {
                if (response.status === 429) next = Math.max(5000, (Number(response.headers.get('Retry-After')) || 10) * 1000);
                throw new Error('Refresh failed');
            }
            if (inbox) {
                const html = await response.text();
                if (html !== lastInboxHtml && !live.contains(document.activeElement)) {
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    live.replaceChildren(...doc.body.childNodes);
                    lastInboxHtml = html;
                }
            } else {
                const data = await response.json();
                setResolved(data.resolved);
                for (const message of data.messages) {
                    append(message);
                    cursor = String(message.id);
                }
                if (data.messages.length === 50) next = 0;
            }
            connectionLabel();
        } catch {
            connection.hidden = false;
            connection.textContent = 'Chưa cập nhật được tin nhắn. Đang thử lại…';
        } finally {
            refreshing = false;
            schedule(queued && next === undefined ? 0 : next);
            queued = false;
        }
    }

    field?.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            if (!send.disabled) composer.requestSubmit();
        }
    });

    composer?.addEventListener('submit', async event => {
        event.preventDefault();
        const body = field.value.trim();
        if (!body || send.disabled) return;
        const payload = new FormData(composer);
        payload.set('message', body);
        send.disabled = true;
        sendStatus.hidden = false;
        sendStatus.textContent = 'Đang gửi…';
        try {
            const response = await fetch(composer.action, {
                method: 'POST', body: payload, redirect: 'error',
                headers: { Accept: 'application/json' },
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.errors?.message?.[0] || 'Chưa gửi được. Nội dung vẫn còn để bạn thử lại.');
            append(data.message, true);
            setResolved(data.resolved);
            if (field.value.trim() === body) field.value = '';
            sendStatus.hidden = true;
            field.focus();
            refresh();
        } catch (error) {
            sendStatus.textContent = error instanceof TypeError ? 'Chưa xác nhận gửi được. Kiểm tra kết nối trước khi thử lại.' : error.message;
        } finally {
            send.disabled = false;
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(timer);
        else refresh();
    });
    window.addEventListener('online', refresh);
    connectionLabel();
    refresh();

    if (window.Pusher && config.key && config.host && csrf) {
        try {
            const socket = new window.Pusher(config.key, {
                cluster: 'mt1', wsHost: config.host, wsPort: Number(config.port), wssPort: Number(config.port),
                forceTLS: Boolean(config.tls), enabledTransports: ['ws', 'wss'], disableStats: true,
                channelAuthorization: { endpoint: config.auth, transport: 'ajax', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } },
            });
            const channel = socket.subscribe(live.dataset.supportChannel);
            channel.bind('pusher:subscription_succeeded', () => { socketReady = true; connectionLabel(); refresh(); });
            channel.bind('pusher:subscription_error', () => { socketReady = false; connectionLabel(); schedule(); });
            channel.bind('support.updated', refresh);
            socket.connection.bind('state_change', ({ current }) => {
                if (current !== 'connected') { socketReady = false; connectionLabel(); schedule(); }
            });
        } catch {
            // Polling remains available if WebSocket setup is unavailable.
        }
    }
});
