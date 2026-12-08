<button id="sneaker-chat-toggle" class="sneaker-chat-launcher" type="button"
        aria-label="Hỏi chatbot" aria-haspopup="dialog" aria-controls="sneaker-chat-box" aria-expanded="false">
    <span class="sneaker-chat-launcher__circle">
        <img class="sneaker-chat-launcher__robot" src="{{ asset('images/chatbot-robot-blue.png') }}" width="60" height="60" alt="" decoding="async">
    </span>
    <span class="sneaker-chat-launcher__label">Hỏi chatbot</span>
</button>

<dialog id="sneaker-chat-box" aria-labelledby="sneaker-chat-title">
    <div class="sneaker-chat-header">
        <div><strong id="sneaker-chat-title">Trợ lý AI</strong><small class="chatbot-source">Hỏi về sản phẩm hoặc cách mua hàng</small></div>
        <button id="sneaker-chat-close" type="button" class="icon-button" aria-label="Đóng trợ lý AI" autofocus>
            <x-icon name="close" />
        </button>
    </div>
    <a class="sneaker-chat-shop" href="{{ route('support.inbox') }}">Chat với cửa hàng</a>
    <small class="sneaker-chat-privacy">
        @auth
            Lịch sử được lưu theo tài khoản. Không nhập mật khẩu hoặc mã xác minh.
        @else
            Lịch sử chỉ lưu tạm trong tab này. Không nhập mật khẩu hoặc mã xác minh.
        @endauth
    </small>
    <button id="sneaker-chat-older" class="btn btn-secondary" type="button" hidden>Xem tin nhắn cũ hơn</button>
    <div id="sneaker-chat-messages" role="log" aria-label="Tin nhắn trợ lý" aria-live="polite">
        <div class="sneaker-message sneaker-bot">Bạn muốn hỏi về sản phẩm, cách đặt hàng hay thanh toán?</div>
    </div>
    <p id="sneaker-chat-status" role="status" class="sneaker-chat-status" hidden></p>
    <form id="sneaker-chat-form" class="sneaker-chat-input">
        <label for="sneaker-chat-text" class="sr-only">Câu hỏi dành cho trợ lý AI</label>
        <input id="sneaker-chat-text" class="form-control" type="text" maxlength="500"
               placeholder="Nhập câu hỏi" required>
        <button id="sneaker-chat-send" class="btn btn-primary" type="submit">Gửi</button>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('sneaker-chat-toggle');
    const box = document.getElementById('sneaker-chat-box');
    const close = document.getElementById('sneaker-chat-close');
    const form = document.getElementById('sneaker-chat-form');
    const input = document.getElementById('sneaker-chat-text');
    const send = document.getElementById('sneaker-chat-send');
    const messages = document.getElementById('sneaker-chat-messages');

    const status = document.getElementById('sneaker-chat-status');
    const older = document.getElementById('sneaker-chat-older');
    const signedIn = @json(auth()->check());
    const visitKey = 'sneaker-ai-visit-v1';
    const guestLifetime = 30 * 60 * 1000;
    const guestLimit = 100;
    let guestTurns = [];
    let guestExpires = 0;
    let guestExpiryTimer;
    let before = null;
    let historyReady = !signedIn;
    let historyLoading = false;
    const greeting = messages.firstElementChild;
    let opener;
    const openAssistant = trigger => {
        opener = trigger;
        if (box.open) return;
        box.show();
        toggle.setAttribute('aria-expanded', 'true');
        if (signedIn && !historyReady) loadHistory();
        if (!signedIn) restoreGuest();
    };
    const showStatus = (message = '', error = false) => {
        status.textContent = message;
        status.classList.toggle('is-error', error);
        status.hidden = !message;
    };
    toggle.addEventListener('click', () => box.open ? box.close() : openAssistant(toggle));
    box.addEventListener('keydown', event => {
        if (event.key === 'Escape') { event.preventDefault(); box.close(); }
    });
    close.addEventListener('click', () => box.close());
    box.addEventListener('close', () => {
        toggle.setAttribute('aria-expanded', 'false');
        opener?.focus();
    });
    function addMessage(text, role, target = messages) {
        const element = document.createElement('div');

        element.className = 'sneaker-message sneaker-' + role;

        const cleanText = String(text)
            .replace(/\r\n/g, '\n')
            .replace(/\n[ \t]*\n[ \t]*\n+/g, '\n\n')
            .trim();

        element.textContent = cleanText;

        target.appendChild(element);
        messages.scrollTop = messages.scrollHeight;
    }

    function renderTurn(data, target = messages) {
        addMessage(data.question, 'user', target);
        addMessage(data.reply, 'bot', target);
            if (Array.isArray(data.products) && data.products.length) {
                const list = document.createElement('ul');
                list.className = 'chatbot-catalog';
                for (const product of data.products) {
                    if (typeof product.url !== 'string' || !/^\/san-pham\/[a-z0-9-]+$/.test(product.url)) continue;
                    const line = document.createElement('li');
                    const link = document.createElement('a');
                    link.href = product.url;
                    link.textContent = product.name;
                    const facts = document.createElement('small');
                    facts.textContent = [product.size && 'Size '+product.size, product.color, Number(product.price).toLocaleString('vi-VN')+'₫', 'Còn '+product.stock].filter(Boolean).join(' · ');
                    line.append(link, facts);
                    list.append(line);
                }
                target.append(list);
                messages.scrollTop = messages.scrollHeight;
            }
            if (data.handoff) {
                const link = document.createElement('a');
                link.href = @json(route('support.inbox'));
                link.textContent = 'Chuyển sang chat với nhân viên';
                link.addEventListener('click', () => {
                    if (typeof data.draft === 'string') sessionStorage.setItem('support-ai-draft', data.draft);
                    else sessionStorage.removeItem('support-ai-draft');
                });
                target.appendChild(link);
                messages.scrollTop = messages.scrollHeight;
            }
    }

    function restoreGuest() {
        try {
            const saved = JSON.parse(sessionStorage.getItem(visitKey) || 'null');
            if (saved && saved.expires > Date.now() && Array.isArray(saved.turns)) {
                guestTurns = saved.turns.slice(-guestLimit);
                guestExpires = saved.expires;
            } else {
                if (saved || guestExpires <= Date.now()) guestTurns = [];
                sessionStorage.removeItem(visitKey);
            }
        } catch {
            if (guestExpires <= Date.now()) guestTurns = [];
        }
        messages.replaceChildren(greeting);
        guestTurns.forEach(turn => renderTurn(turn));
        scheduleGuestExpiry();
    }

    function scheduleGuestExpiry() {
        clearTimeout(guestExpiryTimer);
        if (guestExpires > Date.now() && guestTurns.length) {
            guestExpiryTimer = setTimeout(restoreGuest, guestExpires - Date.now() + 50);
        }
    }

    function saveGuest() {
        guestExpires = Date.now() + guestLifetime;
        scheduleGuestExpiry();
        try {
            sessionStorage.setItem(visitKey, JSON.stringify({ expires: guestExpires, turns: guestTurns }));
        } catch {
            // In-memory history still works when browser storage is unavailable.
        }
    }

    async function loadHistory(earlier = false) {
        if (historyLoading || (earlier && !before)) return;
        historyLoading = true;
        older.disabled = true;
        send.disabled = true;
        showStatus('Đang tải lịch sử trò chuyện.');
        try {
            const url = new URL(@json(route('chatbot.history', absolute: false)), location.origin);
            if (earlier) url.searchParams.set('before', before);
            const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!response.ok) throw new Error('History unavailable');
            const data = await response.json();
            const fragment = document.createDocumentFragment();
            const scrollHeight = messages.scrollHeight;
            const scrollTop = messages.scrollTop;
            data.turns.forEach(turn => renderTurn(turn, fragment));
            if (earlier) {
                greeting.after(fragment);
                messages.scrollTop = scrollTop + messages.scrollHeight - scrollHeight;
            } else {
                messages.replaceChildren(greeting, fragment);
                messages.scrollTop = messages.scrollHeight;
            }
            before = data.before;
            historyReady = true;
            older.hidden = !before;
            showStatus();
        } catch {
            showStatus('Không tải được lịch sử. Bạn có thể thử mở lại khung chat.', true);
        } finally {
            historyLoading = false;
            older.disabled = false;
            send.disabled = false;
        }
    }

    older.addEventListener('click', () => loadHistory(true));
    if (signedIn) {
        try { sessionStorage.removeItem(visitKey); } catch {}
    }
    if (new URLSearchParams(location.search).get('mode') === 'ai' && location.pathname === @json(route('support.index', absolute: false))) {
        openAssistant(document.querySelector('[data-ai-launch]') || toggle);
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const message = input.value.trim();
        if (!message || send.disabled) return;

        if (!signedIn && guestExpires <= Date.now()) restoreGuest();
        input.value = '';
        send.disabled = true;
        older.disabled = true;
        showStatus('Đang gửi câu hỏi…');

        try {
            const response = await fetch(
                @json(route('chatbot.message')),
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token())
                    },
                    body: JSON.stringify({ message, support: true })
                }
            );

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Lỗi máy chủ');
            }

            showStatus();
            if (signedIn && !historyReady) {
                await loadHistory();
                if (!historyReady) renderTurn(data);
            } else {
                renderTurn(data);
            }
            if (!signedIn) {
                guestTurns.push({ question: data.question, reply: data.reply, products: data.products, handoff: data.handoff, draft: data.draft });
                guestTurns = guestTurns.slice(-guestLimit);
                saveGuest();
            }
        } catch {
            input.value ||= message;
            showStatus('Không gửi được. Câu hỏi vẫn còn trong ô nhập để bạn thử lại.', true);
        } finally {
            older.disabled = false;
            send.disabled = false;
        }
    });
});
</script>
