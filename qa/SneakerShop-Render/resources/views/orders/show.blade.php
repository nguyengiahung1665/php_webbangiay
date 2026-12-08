@extends('layouts.app')

@section('title', 'Đơn hàng '.$order->order_code)

@section('content')
@php
    $statusOrder = \App\Models\Order::FLOW;
    $currentIndex = array_search($order->status, $statusOrder, true);
    $statusLabels = \App\Models\Order::LABELS;
@endphp
<div class="container page-shell">
    <ul class="breadcrumb"><li><a href="{{ route('home') }}">Trang chủ</a></li><li><a href="{{ route('orders.index') }}">Đơn hàng</a></li><li>{{ $order->order_code }}</li></ul>
    <header class="page-header"><div><p class="eyebrow">Đặt ngày {{ $order->created_at->format('d/m/Y') }}</p><h1 class="page-title">#{{ $order->order_code }}</h1><p class="page-subtitle">Cập nhật gần nhất {{ $order->updated_at->format('d/m/Y H:i') }}</p></div><span id="order-status-badge" class="status-badge status-{{ $order->status }}">{{ $order->status_label }}</span></header>

    <div class="panel" style="margin-bottom:24px">
        <p id="order-status-refresh" hidden><a href="{{ route('orders.show', $order) }}">Tải lại chi tiết đơn hàng</a></p>
        @if($order->status === 'cancelled')
            <div class="status-badge status-cancelled">Đơn hàng đã hủy</div>
        @else
            <ol class="status-flow" aria-label="Tiến trình đơn hàng">@foreach($statusOrder as $index => $status)<li @if($status === $order->status) aria-current="step" @endif class="status-step {{ $status === $order->status ? 'is-active' : (($currentIndex !== false && $index < $currentIndex) ? 'is-done' : '') }}">{{ $statusLabels[$status] }}</li>@endforeach</ol>
        @endif
        @if($order->cancelled_at)
            <p>Hủy lúc {{ $order->cancelled_at->format('d/m/Y H:i') }} · {{ $order->cancellation_reason }}</p>
        @endif
        @if($order->shop_delivered_at)
            <p>Cửa hàng ghi nhận đã giao lúc {{ $order->shop_delivered_at->format('d/m/Y H:i') }}.</p>
        @endif
        @if($order->customer_received_at)
            <p>Bạn đã xác nhận nhận hàng lúc {{ $order->customer_received_at->format('d/m/Y H:i') }}.</p>
        @endif
        @if($order->completed_at)
            <p>Hoàn thành lúc {{ $order->completed_at->format('d/m/Y H:i') }}.</p>
        @endif
        @if(in_array($order->status, ['shipping', 'delivered'], true))
            <p>{{ $order->status === 'shipping' ? 'Đơn đang trên đường giao. Theo dõi tiến trình tại đây.' : 'Vui lòng xác nhận khi bạn đã nhận đủ sản phẩm.' }}
            <a href="{{ route('support.index') }}">Hỗ trợ</a></p>
        @endif
        <div class="order-actions">
            @if($order->status === 'delivered' && !$order->customer_received_at && !auth()->user()->is_admin)
                <form method="POST" action="{{ route('orders.confirm', $order->id) }}">@csrf<button class="btn btn-primary">Tôi đã nhận được hàng</button></form>
            @endif
            @if($order->canCustomerCancel() && !auth()->user()->is_admin)
                <button type="button" class="btn btn-secondary" id="open-order-cancel">Hủy đơn hàng</button>
                @include('orders.cancel')
            @endif
            @if($order->canReorder())
                @include('orders.reorder')
            @endif
        </div>
    </div>

    @include('orders.payment')
    <div class="order-detail-layout">
        <section class="panel">
            <h2 style="margin-top:0">Sản phẩm đã đặt</h2>
            <div class="order-mini-list">
                @foreach($order->items as $item)
                    <div class="order-mini-item"><img src="{{ $item->product?->thumbnail_url ?? asset('images/product-placeholder.svg') }}" alt="{{ $item->product_name }}" data-product-image data-fallback-src="{{ asset('images/product-placeholder.svg') }}"><div><strong>{{ $item->product_name }}</strong><small>{{ $item->variant_label }} · SL {{ $item->quantity }}</small></div><strong>{{ number_format($item->subtotal) }}₫</strong></div>
                @endforeach
            </div>
        </section>

        <aside>
            <section class="summary-card" style="position:static;margin-bottom:18px"><h2>Thông tin giao hàng</h2><p><strong>{{ $order->full_name }}</strong></p><p class="page-subtitle">{{ $order->phone }}<br>{{ $order->email }}<br>{{ $order->address }}</p>@if($order->note)<p class="page-subtitle"><strong>Ghi chú:</strong> {{ $order->note }}</p>@endif</section>
            <section class="summary-card" style="position:static"><h2>Thanh toán</h2><div class="summary-line"><span>Tạm tính</span><strong>{{ number_format($order->order_subtotal ?? $order->total_price - $order->shipping_fee) }}₫</strong></div><div class="summary-line"><span>Phí vận chuyển</span><strong>{{ $order->shipping_fee ? number_format($order->shipping_fee).'₫' : 'Miễn phí' }}</strong></div>@if($order->discount_total)<div class="summary-line"><span>{{ $order->pricing_snapshot['name'] }}</span><strong>−{{ number_format($order->discount_total) }}₫</strong></div>@endif<div class="summary-total"><span>Tổng cộng</span><strong>{{ number_format($order->total_price) }}₫</strong></div><p class="page-subtitle">{{ $order->payment_method_label }}</p></section>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const cancelDialog = document.getElementById('order-cancel');
    if (cancelDialog) {
        const reason = cancelDialog.querySelector('[name="reason"]');
        const details = cancelDialog.querySelector('[name="details"]');
        const syncReason = () => {
            details.required = reason.value === 'other';
            details.disabled = !details.required;
            details.parentElement.hidden = !details.required;
        };
        reason.addEventListener('change', syncReason);
        syncReason();
        document.getElementById('open-order-cancel').addEventListener('click', () => cancelDialog.showModal());
        cancelDialog.querySelectorAll('[data-close]').forEach(button => button.addEventListener('click', () => cancelDialog.close()));
        if (cancelDialog.dataset.hasErrors === '1') cancelDialog.showModal();
    }
    if (!window.Echo) return;
    window.Echo.private('order.{{ $order->id }}').listen('.status.updated', event => {
        const badge = document.getElementById('order-status-badge');
        badge.textContent = event.status_label;
        badge.className = 'status-badge status-' + event.status;
        document.getElementById('order-status-refresh').hidden = false;
        window.Toast?.show('Trạng thái đơn hàng vừa được cập nhật.', 'info');
    });
});
</script>
@endpush
