function startSuccessCountdown(card) {
    const seconds = card.querySelector('[data-countdown-seconds]');
    const message = card.querySelector('[data-countdown]');
    const deadline = Date.now() + 5000;
    let timer;

    const stop = () => {
        clearTimeout(timer);
        message.hidden = true;
    };

    function tick() {
        const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        seconds.textContent = remaining;
        if (remaining === 0) {
            window.location.assign(card.dataset.orderSuccess);
        } else {
            timer = setTimeout(tick, Math.max(1, deadline - Date.now() - (remaining - 1) * 1000));
        }
    }

    card.querySelectorAll('[data-stop-countdown]').forEach(link => link.addEventListener('click', stop));
    window.addEventListener('pagehide', stop, { once: true });
    message.hidden = false;
    tick();
}

function watchTransfer(section) {
    let timer;
    let stopped = false;

    async function check() {
        try {
            const response = await fetch(section.dataset.transferStatus, {
                cache: 'no-store',
                headers: { Accept: 'application/json' },
            });
            if ([401, 403, 404].includes(response.status)) return;
            if (response.ok) {
                const { success_url: successUrl, waiting } = await response.json();
                if (stopped) return;
                if (successUrl) {
                    window.location.assign(successUrl);
                    return;
                }
                if (!waiting) {
                    window.location.reload();
                    return;
                }
            }
        } catch {
            // The status check resumes after a transient connection error.
        }
        if (!stopped) timer = setTimeout(check, 4000);
    }

    window.addEventListener('pagehide', () => {
        stopped = true;
        clearTimeout(timer);
    }, { once: true });
    timer = setTimeout(check, 4000);
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-order-success]').forEach(startSuccessCountdown);
    document.querySelectorAll('[data-transfer-status]').forEach(watchTransfer);

    document.querySelectorAll('[data-transfer-copy]').forEach(details => {
        if (!navigator.clipboard?.writeText) return;
        const status = details.querySelector('[data-copy-status]');
        details.querySelectorAll('[data-copy-value]').forEach(button => {
            if (!button.dataset.copyValue) return;
            button.hidden = false;
            button.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(button.dataset.copyValue);
                    status.textContent = 'Đã sao chép.';
                } catch {
                    status.textContent = 'Hãy chọn và sao chép giá trị hiển thị.';
                }
            });
        });
    });
});
