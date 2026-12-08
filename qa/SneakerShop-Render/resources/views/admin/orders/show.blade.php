@extends('admin.layouts.admin')

@section('title', 'Chi tiết đơn hàng')

@section('content')
@php
    $labels = \App\Models\Order::LABELS;
    $allowed = $order->allowedStatusTransitions();
@endphp
<div class="page-header"><h2>📦 Chi tiết đơn hàng #{{ $order->order_code }}</h2><a href="/admin/don-hang" class="btn btn-secondary">← Quay lại</a></div>
<div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(300px,1fr);gap:24px" class="order-detail-grid">
    <div class="card">
        <h3 style="font-weight:600;margin-bottom:16px">Sản phẩm đã đặt</h3>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Sản phẩm trong đơn"><table><thead><tr><th>Sản phẩm</th><th>SKU / Size / Màu</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th></tr></thead><tbody>
        @foreach($order->items as $item)
            <tr><td>{{ $item->product_name }}</td><td style="font-size:13px">{{ $item->variant_sku ?? '—' }}<br>{{ $item->variant_size ? 'Size '.$item->variant_size : '' }} {{ $item->variant_color_name ? '/ '.$item->variant_color_name : '' }}</td><td>{{ number_format($item->product_price) }}₫</td><td>{{ $item->quantity }}</td><td style="font-weight:600">{{ number_format($item->subtotal) }}₫</td></tr>
        @endforeach
        </tbody></table></div>
    </div>
    <div>
        <div class="card" style="margin-bottom:24px">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px"><h3 style="font-weight:600">Trạng thái đơn hàng</h3><span class="badge badge-{{ $order->status_color }}">{{ $order->status_label }}</span></div>
            @if($order->status === 'cancelled')
                <div class="status-cancelled" style="margin-top:18px">Đã hủy</div>
            @else
                <div class="status-flow">
                    @foreach(\App\Models\Order::FLOW as $index => $status)
                        @php $currentIndex = array_search($order->status, \App\Models\Order::FLOW, true); @endphp
                        <div class="status-step {{ $status === $order->status ? 'is-active' : (($currentIndex !== false && $index < $currentIndex) ? 'is-done' : '') }}">{{ $labels[$status] }}</div>
                    @endforeach
                </div>
            @endif
            @if($order->shop_delivered_at)<p>Shop xác nhận giao lúc {{ $order->shop_delivered_at->format('d/m/Y H:i') }}</p>@endif
            @if($order->customer_received_at)<p>Khách xác nhận nhận lúc {{ $order->customer_received_at->format('d/m/Y H:i') }}</p>@endif
            @if($order->cancellation_reason)<p style="overflow-wrap:anywhere">Lý do hủy: {{ $order->cancellation_reason }}</p>@endif
            @if($order->events->isNotEmpty())
                <details style="margin:12px 0"><summary>Lịch sử đơn hàng</summary><ul>
                    @foreach($order->events as $event)
                        <li>{{ $event->created_at->format('d/m/Y H:i') }} · {{ $event->actor?->name ?? 'Hệ thống' }} · {{ $labels[$event->to_status] ?? $event->to_status }} @if($event->action === 'customer_received') · Khách xác nhận đã nhận @endif</li>
                    @endforeach
                </ul></details>
            @endif
            @include('admin.orders.payment')
            @if(count($allowed))<button type="button" class="btn btn-primary w-full" id="open-status-modal" style="justify-content:center">Cập nhật trạng thái</button>@else<p style="margin-top:16px;color:#64748b;font-size:13px">Chưa có bước giao hàng tiếp theo. Kiểm tra trạng thái đơn và thanh toán.</p>@endif
        </div>
        <div class="card">
            <h3 style="font-weight:600;margin-bottom:16px">Thông tin khách hàng</h3>
            <p style="font-size:14px;margin-bottom:6px"><strong>{{ $order->full_name }}</strong></p><p style="font-size:14px;color:#666;margin-bottom:4px">📞 {{ $order->phone }}</p><p style="font-size:14px;color:#666;margin-bottom:4px">✉️ {{ $order->email }}</p><p style="font-size:14px;color:#666">📍 {{ $order->address }}</p>
            @if($order->note)<p style="font-size:14px;margin-top:8px;padding:8px;background:#f9f9f9;border-radius:6px">📝 Ghi chú: {{ $order->note }}</p>@endif
            <hr style="margin:16px 0"><div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:6px"><span style="color:#666">Tạm tính</span><span>{{ number_format($order->order_subtotal ?? $order->total_price - $order->shipping_fee) }}₫</span></div><div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:6px"><span style="color:#666">Phí ship</span><span>{{ $order->shipping_fee > 0 ? number_format($order->shipping_fee).'₫' : 'Miễn phí' }}</span></div>@if($order->discount_total)<p>Ưu đãi {{ $order->pricing_snapshot['name'] }} · −{{ number_format($order->discount_total) }}₫</p>@endif<div style="display:flex;justify-content:space-between;font-size:20px;font-weight:700;padding-top:8px;border-top:2px solid #f0f0f0"><span>Tổng</span><span style="color:#e94560">{{ number_format($order->total_price) }}₫</span></div>
        </div>
    </div>
</div>

@if(count($allowed))
<dialog class="order-status-modal" id="status-modal" aria-labelledby="status-modal-title">
    <div class="app-modal__dialog">
        <button type="button" class="app-modal__close" data-status-close aria-label="Đóng">&times;</button>
        <h2 id="status-modal-title">Cập nhật trạng thái</h2>
        <p>Trạng thái hiện tại: <strong>{{ $labels[$order->status] }}</strong></p>
        <form method="POST" action="/admin/don-hang/{{ $order->id }}/cap-nhat" id="status-form">
            @csrf
            <div class="form-group" style="margin-top:18px">
                <label for="status">Trạng thái mới</label>
                <select name="status" id="status" class="form-control" aria-describedby="status-description" autofocus>
                    @foreach($allowed as $status)
                        <option value="{{ $status }}">{{ $status === 'delivered' ? 'Đã giao hàng' : $labels[$status] }}</option>
                    @endforeach
                </select>
                <small id="status-description" style="display:block;margin-top:8px;color:#64748b"></small>
            </div>
            <div class="app-modal__actions">
                <button type="button" class="btn btn-secondary" data-status-close>Hủy</button>
                <button type="button" class="btn btn-primary" id="review-status-change">Xác nhận cập nhật</button>
            </div>
        </form>
    </div>
</dialog>
@endif
@endsection

@push('styles')
<style>
    @media (max-width: 900px) {
        .order-detail-grid { grid-template-columns: 1fr !important; }
    }
    .order-status-modal[open] {
        position: fixed;
        inset: 0;
        display: grid;
        place-items: center;
        width: 100%;
        max-width: none;
        height: 100%;
        max-height: none;
        padding: 20px;
        background: transparent;
    }
    .order-status-modal::backdrop {
        background: rgba(15, 23, 42, .58);
        backdrop-filter: blur(3px);
    }
    .order-status-modal .app-modal__dialog {
        max-height: 100%;
        overflow-y: auto;
    }
    body:has(.order-status-modal[open]) { overflow: hidden; }
</style>
@endpush
@push('scripts')
@if(count($allowed))
<script>
(() => {
    const dialog = document.getElementById('status-modal');
    const trigger = document.getElementById('open-status-modal');
    const select = document.getElementById('status');
    const form = document.getElementById('status-form');
    const review = document.getElementById('review-status-change');
    const labels = @json($labels);
    const orderCode = @json($order->order_code);
    const currentStatus = @json($order->status);
    const descriptions = {
        processing: 'Đơn hàng sẽ được chuyển sang khâu xử lý.',
        confirmed: 'Cửa hàng đã xác nhận đơn.',
        shipping: 'Đơn đang được giao tới khách.',
        delivered: 'Ghi nhận đã giao và chờ khách xác nhận nếu khách chưa xác nhận.',
        cancelled: 'Đơn hàng bị hủy và tồn kho sản phẩm sẽ được hoàn lại.',
    };

    function updateDescription() {
        document.getElementById('status-description').textContent = descriptions[select.value] ?? '';
    }

    trigger.addEventListener('click', () => dialog.showModal());
    dialog.addEventListener('click', event => {
        if (event.target === dialog || event.target.closest('[data-status-close]')) dialog.close();
    });
    dialog.addEventListener('keydown', event => {
        if (event.key !== 'Tab') return;
        const controls = [...dialog.querySelectorAll('button, select')].filter(element => !element.disabled);
        const first = controls[0];
        const last = controls.at(-1);
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
    select.addEventListener('change', updateDescription);
    updateDescription();

    review.addEventListener('click', () => {
        dialog.close();
        const cancelling = select.value === 'cancelled';
        const transition = labels[currentStatus] + ' sang ' + labels[select.value];
        ConfirmModal.open({
            title: cancelling ? 'Xác nhận hủy đơn hàng' : 'Xác nhận cập nhật',
            message: cancelling
                ? 'Bạn có chắc muốn hủy đơn hàng này?\nTồn kho của các sản phẩm trong đơn sẽ được hoàn lại.'
                : 'Bạn có chắc muốn chuyển đơn hàng #' + orderCode + ' từ ' + transition + '?',
            confirmText: cancelling ? 'Hủy đơn hàng' : 'Cập nhật',
            type: cancelling ? 'danger' : 'primary',
            onConfirm: () => form.submit(),
        });
    });
})();
</script>
@endif
@endpush
