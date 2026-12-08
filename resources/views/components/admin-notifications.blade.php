<div class="admin-notifications" id="admin-notifications" data-ready="1"
    data-list-url="{{ route('admin.notifications.index', absolute: false) }}"
    data-read-url="{{ route('admin.notifications.read', absolute: false) }}"
    data-socket-url="{{ route('support.socket', absolute: false) }}"
    data-socket-key="{{ config('broadcasting.connections.support-reverb.key') }}"
    data-socket-host="{{ config('broadcasting.connections.support-reverb.options.host') }}"
    data-socket-port="{{ config('broadcasting.connections.support-reverb.options.port') }}"
    data-socket-tls="{{ config('broadcasting.connections.support-reverb.options.useTLS') ? '1' : '0' }}">
    <button type="button" class="notification-bell" id="notification-bell" aria-label="Thông báo" title="Thông báo" aria-expanded="false" aria-controls="notification-panel">
        <x-icon name="bell" size="20" aria-hidden="true" />
        <span class="notification-count" id="notification-count" hidden>0</span>
    </button>
    <div class="notification-panel" id="notification-panel" hidden>
        <div class="notification-panel__header">
            <strong>Thông báo</strong>
            <button type="button" id="notifications-mark-read" hidden>Đánh dấu tất cả đã đọc</button>
        </div>
        <div id="notification-list" class="notification-list"></div>
        <p id="notification-empty" class="notification-empty">Đang tải thông báo…</p>
    </div>
    <span id="notification-announcement" class="sr-only" role="status"></span>
</div>
@push('scripts')
<script defer src="{{ asset('js/admin-bell.js') }}"></script>
@endpush
