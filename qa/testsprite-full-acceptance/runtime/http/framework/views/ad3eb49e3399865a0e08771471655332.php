<button id="sneaker-chat-toggle" class="btn btn-secondary" type="button"
        aria-haspopup="dialog" aria-controls="sneaker-chat-box" aria-expanded="false">
    <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'mail','size' => '18']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'mail','size' => '18']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?> Sneaker AI
</button>

<dialog id="sneaker-chat-box" aria-labelledby="sneaker-chat-title">
    <div class="sneaker-chat-header">
        <div><strong id="sneaker-chat-title">Trợ lý AI</strong><small class="chatbot-source">Chế độ tự động theo FAQ và catalog · Không dùng Gemini</small></div>
        <button id="sneaker-chat-close" type="button" class="icon-button" aria-label="Đóng trợ lý AI" autofocus>
            <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'close']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'close']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
        </button>
    </div>
    <a class="sneaker-chat-shop" href="<?php echo e(route('support.inbox')); ?>">Chat với cửa hàng</a>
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
    let opener;
    const openAssistant = trigger => {
        opener = trigger;
        box.showModal();
        toggle.setAttribute('aria-expanded', 'true');
    };
    const showStatus = (message = '', error = false) => {
        status.textContent = message;
        status.classList.toggle('is-error', error);
        status.hidden = !message;
    };
    toggle.addEventListener('click', () => openAssistant(toggle));
    close.addEventListener('click', () => box.close());
    box.addEventListener('close', () => {
        toggle.setAttribute('aria-expanded', 'false');
        opener?.focus();
    });
    if (new URLSearchParams(location.search).get('mode') === 'ai' && location.pathname === <?php echo json_encode(route('support.index', absolute: false), 512) ?>) {
        openAssistant(document.querySelector('[data-ai-launch]') || toggle);
    }

    function addMessage(text, role) {
        const element = document.createElement('div');

        element.className = 'sneaker-message sneaker-' + role;

        const cleanText = String(text)
            .replace(/\r\n/g, '\n')
            .replace(/\n[ \t]*\n[ \t]*\n+/g, '\n\n')
            .trim();

        element.textContent = cleanText;

        messages.appendChild(element);
        messages.scrollTop = messages.scrollHeight;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const message = input.value.trim();
        if (!message || send.disabled) return;

        addMessage(message, 'user');
        input.value = '';
        send.disabled = true;
        showStatus('Đang gửi câu hỏi…');

        try {
            const response = await fetch(
                <?php echo json_encode(route('chatbot.message'), 15, 512) ?>,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': <?php echo json_encode(csrf_token(), 15, 512) ?>
                    },
                    body: JSON.stringify({ message, support: true })
                }
            );

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Lỗi máy chủ');
            }

            showStatus();
            addMessage(data.reply || 'Không có phản hồi.', 'bot');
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
                messages.append(list);
                messages.scrollTop = messages.scrollHeight;
            }
            if (data.handoff) {
                const link = document.createElement('a');
                link.href = <?php echo json_encode(route('support.inbox'), 15, 512) ?>;
                link.textContent = 'Chuyển sang chat với nhân viên';
                link.addEventListener('click', () => {
                    if (typeof data.draft === 'string') sessionStorage.setItem('support-ai-draft', data.draft);
                    else sessionStorage.removeItem('support-ai-draft');
                });
                messages.appendChild(link);
                messages.scrollTop = messages.scrollHeight;
            }
        } catch {
            input.value ||= message;
            showStatus('Không gửi được. Câu hỏi vẫn còn trong ô nhập để bạn thử lại.', true);
        } finally {
            send.disabled = false;
        }
    });
});
</script>
<?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/components/chatbot.blade.php ENDPATH**/ ?>