const toastIcons = { success: '✓', error: '!', warning: '⚠', info: 'i' };

// Product images may come from older database rows or remote URLs. If one
// cannot be loaded, replace it once with the local storefront placeholder.
function useProductPlaceholder(image) {
    if (!(image instanceof HTMLImageElement) || !image.matches('[data-product-image]')) return;
    const fallback = image.dataset.fallbackSrc;
    if (!fallback || image.src === fallback || image.dataset.fallbackApplied === '1') return;
    image.dataset.fallbackApplied = '1';
    image.src = fallback;
}

document.addEventListener('error', event => useProductPlaceholder(event.target), true);

function removeToast(toast) {
    if (!toast || toast.classList.contains('is-leaving')) return;
    toast.classList.add('is-leaving');
    window.setTimeout(() => toast.remove(), 250);
}

export function showToast(message, type = 'info', duration = 7000) {
    const container = document.getElementById('toast-container');
    if (!container || !message) return;
    const safeType = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info';
    const toast = document.createElement('div');
    toast.className = `app-toast app-toast--${safeType}`;
    toast.setAttribute('role', safeType === 'error' ? 'alert' : 'status');
    const icon = document.createElement('span');
    icon.className = 'app-toast__icon';
    icon.textContent = toastIcons[safeType];
    const text = document.createElement('div');
    text.className = 'app-toast__message';
    text.textContent = message;
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'app-toast__close';
    close.setAttribute('aria-label', 'Đóng thông báo');
    close.innerHTML = '&times;';
    toast.append(icon, text, close);
    container.append(toast);
    close.addEventListener('click', () => removeToast(toast));
    window.setTimeout(() => removeToast(toast), duration);
}

export function friendlyApiMessage(status) {
    return ({
        401: 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
        403: 'Bạn không có quyền thực hiện thao tác này.',
        404: 'Không tìm thấy dữ liệu yêu cầu.',
        422: 'Thông tin nhập vào chưa hợp lệ. Vui lòng kiểm tra lại.',
        500: 'Hệ thống đang gặp sự cố. Vui lòng thử lại sau.',
    })[status] || 'Không thể thực hiện thao tác. Vui lòng thử lại.';
}

export function initUi() {
    document.querySelectorAll('.app-toast').forEach(toast => {
        const type = [...toast.classList].find(name => name.startsWith('app-toast--'))?.replace('app-toast--', '') || 'info';
        const icon = toast.querySelector('.app-toast__icon');
        if (icon && !icon.textContent) icon.textContent = toastIcons[type] || 'i';
        toast.querySelector('.app-toast__close')?.addEventListener('click', () => removeToast(toast));
        window.setTimeout(() => removeToast(toast), Number(toast.dataset.autoDismiss || 7000));
    });
}

function setupDrawer({ panel, trigger, close, backdrop, breakpoint, useHidden = false }) {
    if (!panel || !trigger || !close || !backdrop) return;
    const viewport = window.matchMedia(breakpoint);
    const controls = 'a[href], button, input, select, textarea, summary, [tabindex="0"]';
    let open = false;

    const update = (next, restoreFocus = false) => {
        const wasOpen = open;
        open = next;
        panel.classList.toggle('is-open', open);
        if (useHidden) panel.hidden = !open;
        panel.inert = viewport.matches && !open;
        backdrop.hidden = !open;
        trigger.setAttribute('aria-expanded', String(open));
        if (open || wasOpen) document.body.classList.toggle('nav-open', open);
        if (open) {
            panel.setAttribute('role', 'dialog');
            panel.setAttribute('aria-modal', 'true');
            close.focus();
        } else {
            panel.removeAttribute('role');
            panel.removeAttribute('aria-modal');
            if (wasOpen && restoreFocus) trigger.focus();
        }
    };

    trigger.addEventListener('click', () => update(!open, true));
    close.addEventListener('click', () => update(false, true));
    backdrop.addEventListener('click', () => update(false, true));
    viewport.addEventListener('change', () => update(false));
    document.addEventListener('keydown', event => {
        if (!open || event.defaultPrevented) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            update(false, true);
        }
        if (event.key !== 'Tab') return;
        const focusable = [...panel.querySelectorAll(controls)].filter(control =>
            !control.disabled && control.tabIndex >= 0 && control.getClientRects().length);
        const first = focusable[0], last = focusable.at(-1);
        const active = document.activeElement;
        if (!panel.contains(active) || (event.shiftKey ? active === first : active === last)) {
            event.preventDefault();
            (event.shiftKey ? last : first)?.focus();
        }
    });
    update(false);
}

let confirmCallback = null;
let confirmPreviousFocus = null;
export const ConfirmModal = {
    open(options = {}) {
        const modal = document.getElementById('confirm-modal');
        if (!modal) return;
        confirmPreviousFocus = document.activeElement;
        modal.querySelector('#confirm-modal-title').textContent = options.title || 'Xác nhận thao tác';
        modal.querySelector('#confirm-modal-message').textContent = options.message || 'Bạn có chắc muốn tiếp tục?';
        const submit = modal.querySelector('#confirm-modal-submit');
        const cancel = modal.querySelector('.app-modal__actions [data-confirm-cancel]');
        submit.textContent = options.confirmText || 'Xác nhận';
        if (cancel) cancel.textContent = options.cancelText || 'Hủy';
        submit.className = `btn ${options.type === 'danger' ? 'btn-danger' : 'btn-primary'}`;
        modal.classList.toggle('app-modal--danger', options.type === 'danger');
        confirmCallback = options.onConfirm || null;
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        window.setTimeout(() => (options.type === 'danger' ? cancel : submit)?.focus(), 0);
    },
    close() {
        const modal = document.getElementById('confirm-modal');
        if (!modal) return;
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
        confirmCallback = null;
        confirmPreviousFocus?.focus();
    },
};

document.addEventListener('DOMContentLoaded', () => {
    initUi();
    document.querySelectorAll('img[data-product-image]').forEach(image => {
        if (image.complete && !image.naturalWidth) useProductPlaceholder(image);
    });
    window.Toast = { show: showToast, friendlyApiMessage };
    window.ConfirmModal = ConfirmModal;
    document.querySelectorAll('[data-confirm-cancel]').forEach(button => button.addEventListener('click', () => ConfirmModal.close()));
    document.getElementById('confirm-modal-submit')?.addEventListener('click', () => { const callback = confirmCallback; ConfirmModal.close(); callback?.(); });
    document.addEventListener('keydown', event => {
        const modal = document.getElementById('confirm-modal');
        if (!modal || modal.hidden) return;
        if (event.key === 'Escape') { ConfirmModal.close(); return; }
        if (event.key === 'Tab') {
            const controls = [...modal.querySelectorAll('button, a[href], input, select, textarea, [tabindex="0"]')].filter(e => !e.disabled && e.getClientRects().length);
            const first = controls[0], last = controls.at(-1);
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
        }
    });
    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', event => {
            if (form.dataset.confirmed === '1') return;
            event.preventDefault();
            ConfirmModal.open({
                title: form.dataset.confirmTitle || 'Xác nhận thao tác',
                message: form.dataset.confirm || 'Bạn có chắc muốn tiếp tục?',
                confirmText: form.dataset.confirmText || 'Xác nhận',
                type: form.dataset.confirmType || 'danger',
                onConfirm: () => { form.dataset.confirmed = '1'; form.requestSubmit(); },
            });
        });
    });

    setupDrawer({
        panel: document.querySelector('[data-mobile-menu]'),
        trigger: document.querySelector('[data-mobile-menu-toggle]'),
        close: document.querySelector('[data-mobile-menu-close]'),
        backdrop: document.querySelector('.mobile-nav-backdrop'),
        breakpoint: '(max-width: 1120px)',
        useHidden: true,
    });
    setupDrawer({
        panel: document.querySelector('[data-catalog-filters]'),
        trigger: document.querySelector('[data-filter-open]'),
        close: document.querySelector('[data-filter-close]'),
        backdrop: document.querySelector('.catalog-backdrop'),
        breakpoint: '(max-width: 900px)',
    });
    setupDrawer({
        panel: document.querySelector('[data-admin-nav]'),
        trigger: document.querySelector('[data-admin-nav-toggle]'),
        close: document.querySelector('[data-admin-nav-close]'),
        backdrop: document.querySelector('.admin-nav-backdrop'),
        breakpoint: '(max-width: 900px)',
    });

    const mobileSearch = document.querySelector('[data-mobile-search]');
    const searchToggle = document.querySelector('[data-mobile-search-toggle]');
    if (mobileSearch && searchToggle) {
        const setSearch = open => {
            mobileSearch.hidden = !open;
            searchToggle.setAttribute('aria-expanded', String(open));
            if (open) mobileSearch.querySelector('input')?.focus();
        };
        searchToggle.addEventListener('click', () => setSearch(mobileSearch.hidden));
        mobileSearch.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;
            setSearch(false);
            searchToggle.focus();
        });
    }

    const account = document.querySelector('.account-menu');
    const accountTrigger = account?.querySelector('.account-menu__trigger');
    if (accountTrigger) {
        const setAccount = open => {
            account.classList.toggle('is-open', open);
            accountTrigger.setAttribute('aria-expanded', String(open));
        };
        accountTrigger.addEventListener('click', event => {
            const open = !account.classList.contains('is-open');
            setAccount(open);
            if (open && event.detail === 0) account.querySelector('.account-menu__panel a')?.focus();
        });
        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape' || !account.classList.contains('is-open')) return;
            setAccount(false);
            accountTrigger.focus();
        });
        document.addEventListener('click', event => {
            if (!account.contains(event.target)) setAccount(false);
        });
        account.addEventListener('focusout', event => {
            if (!account.contains(event.relatedTarget)) setAccount(false);
        });
    }

    document.querySelectorAll('[data-navigate-select]').forEach(select => {
        select.addEventListener('change', () => { if (select.value) window.location.assign(select.value); });
    });

    document.querySelectorAll('form[data-wishlist-form]').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const button = event.submitter || form.querySelector('button');
            if (!button || button.disabled) return;
            button.disabled = true;
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json',
                    },
                });
                if (!response.ok) throw new Error(String(response.status));
                const data = await response.json();
                const wishlistLink = document.querySelector('[data-wishlist-link]');
                if (wishlistLink && Number.isInteger(data.count)) {
                    const badge = wishlistLink.querySelector('.action-badge') || document.createElement('span');
                    badge.className = 'action-badge';
                    badge.textContent = data.count > 99 ? '99+' : String(data.count);
                    if (data.count) wishlistLink.append(badge);
                    else badge.remove();
                }
                button.classList.toggle('is-active', data.wished);
                button.setAttribute('aria-pressed', String(data.wished));
                button.setAttribute('aria-label', data.wished ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích');
                if (!data.wished && form.dataset.removeCard === '1') {
                    form.closest('.product-card')?.remove();
                    if (!document.querySelector('.product-card')) window.location.reload();
                }
                showToast(data.wished ? 'Đã thêm vào danh sách yêu thích.' : 'Đã bỏ khỏi danh sách yêu thích.', 'success');
            } catch (error) {
                showToast(friendlyApiMessage(Number(error.message)), 'error');
            } finally {
                button.disabled = false;
            }
        });
    });
});
