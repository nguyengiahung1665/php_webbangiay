document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('admin-notifications');
    if (!root) return;
    const bell = document.getElementById('notification-bell');
    const badge = document.getElementById('notification-count');
    const panel = document.getElementById('notification-panel');
    const list = document.getElementById('notification-list');
    const empty = document.getElementById('notification-empty');
    const markAll = document.getElementById('notifications-mark-read');
    const announcement = document.getElementById('notification-announcement');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    let connected = false, inFlight = false, again = false, previousUnread, timer;
    const date = new Intl.DateTimeFormat('vi-VN', {dateStyle:'short', timeStyle:'short', timeZone:'Asia/Ho_Chi_Minh'});
    const ordinaryHeaders = {Accept:'application/json'};
    const setPanel = visible => {
        panel.hidden = !visible;
        bell.setAttribute('aria-expanded', String(visible));
    };
    function render(data) {
        const unread = data.unread;
        badge.textContent = unread > 99 ? '99+' : String(unread);
        badge.hidden = unread === 0;
        bell.setAttribute('aria-label', unread ? 'Thông báo: ' + unread + ' chưa đọc' : 'Thông báo');
        markAll.hidden = unread === 0;
        if (previousUnread !== undefined && unread > previousUnread) announcement.textContent = bell.getAttribute('aria-label');
        previousUnread = unread;
        empty.hidden = data.items.length > 0;
        empty.textContent = 'Chưa có thông báo mới.';
        const nodes = document.createDocumentFragment();
        for (const item of data.items) {
            const url = new URL(item.url, location.origin);
            if (url.origin !== location.origin) continue;
            const link = document.createElement('a');
            link.href = url.href;
            link.dataset.id = item.id;
            link.dataset.type = item.type;
            link.className = 'notification-item' + (item.unread ? ' is-unread' : '');
            const icon = document.createElement('span');
            icon.className = 'notification-item__icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.textContent = item.type === 'chat' ? '💬' : '📦';
            const info = document.createElement('span');
            const title = document.createElement('strong');
            title.textContent = item.title;
            const detail = document.createElement('small');
            detail.textContent = item.detail;
            const time = document.createElement('time');
            time.dateTime = item.date;
            time.textContent = date.format(new Date(item.date));
            info.append(title, detail, time);
            link.append(icon, info);
            nodes.append(link);
        }
        const focus = list.contains(document.activeElement) ? document.activeElement.dataset.id : null;
        list.replaceChildren(nodes);
        if (focus) Array.from(list.children).find(link => link.dataset.id === focus)?.focus();
    }
    function schedule(delay) {
        clearTimeout(timer);
        if (!document.hidden) timer = setTimeout(refresh, delay ?? (connected ? 20000 : 5000));
    }
    async function refresh() {
        if (document.hidden) return;
        if (inFlight) { again = true; return; }
        inFlight = true;
        try {
            const response = await fetch(root.dataset.listUrl, {cache:'no-store', headers:ordinaryHeaders, signal:AbortSignal.timeout(7000)});
            if (!response.ok) throw new Error('Alerts unavailable');
            render(await response.json());
        } catch {
            if (previousUnread === undefined) empty.textContent = 'Chưa tải được thông báo.';
        } finally {
            inFlight = false;
            schedule(again ? 0 : undefined);
            again = false;
        }
    }
    async function mark(type, id) {
        const response = await fetch(root.dataset.readUrl, {
            method:'POST', headers:{...ordinaryHeaders, 'Content-Type':'application/json', 'X-CSRF-TOKEN':csrf},
            body:JSON.stringify({type,id}), signal:AbortSignal.timeout(5000),
        });
        if (!response.ok) throw new Error('Read update failed');
    }
    bell.addEventListener('click', () => {
        setPanel(panel.hidden);
        if (!panel.hidden) refresh();
    });
    root.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !panel.hidden) { setPanel(false); bell.focus(); }
    });
    document.addEventListener('click', e => { if (!root.contains(e.target)) setPanel(false); });
    markAll.addEventListener('click', async () => {
        markAll.disabled = true;
        try { await mark('all'); await refresh(); }
        catch { announcement.textContent = 'Chưa đánh dấu được. Vui lòng thử lại.'; }
        finally { markAll.disabled = false; }
    });
    list.addEventListener('click', async e => {
        const link = e.target.closest('a.is-unread');
        if (!link || e.metaKey || e.ctrlKey || e.altKey || e.shiftKey) return;
        e.preventDefault();
        try { await mark(link.dataset.type, link.dataset.id); } catch {}
        location.assign(link.href);
    });
    document.addEventListener('visibilitychange', () => document.hidden ? clearTimeout(timer) : refresh());
    refresh();

    if (window.Pusher && root.dataset.socketKey && csrf) {
        try {
            const pusher = new window.Pusher(root.dataset.socketKey, {
                cluster:'mt1', wsHost:root.dataset.socketHost, wsPort:Number(root.dataset.socketPort),
                wssPort:Number(root.dataset.socketPort), forceTLS:root.dataset.socketTls === '1',
                enabledTransports:['ws','wss'], disableStats:true,
                channelAuthorization:{endpoint:root.dataset.socketUrl, transport:'ajax', headers:{'X-CSRF-TOKEN':csrf, Accept:'application/json'}},
            });
            const channel = pusher.subscribe('private-support.inbox');
            channel.bind('pusher:subscription_succeeded', () => { connected = true; refresh(); });
            channel.bind('pusher:subscription_error', () => { connected = false; schedule(); });
            channel.bind('support.updated', refresh);
            pusher.connection.bind('state_change', ({current}) => {
                if (current !== 'connected') { connected = false; schedule(); }
            });
        } catch { /* Fallback: authenticated HTTP refresh. */ }
    }
});
