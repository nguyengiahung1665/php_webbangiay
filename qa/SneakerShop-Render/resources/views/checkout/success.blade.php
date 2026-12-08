@extends('layouts.app')

@section('title', 'Đặt hàng thành công')

@section('content')
<div class="container page-shell">
    <section class="success-card" data-order-success="{{ route('home', absolute: false) }}">
        <div class="success-card__icon" aria-hidden="true"><x-icon name="check" size="42" /></div>
        <h1 class="page-title">Đặt hàng thành công</h1>
        <p class="page-subtitle">Cảm ơn bạn đã mua sắm tại SneakerShop.</p>
        <div class="success-card__code">{{ $order->order_code }}</div>
        <dl class="success-card__payment">
            <div><dt>Phương thức thanh toán</dt><dd>{{ $order->payment_method_label }}</dd></div>
            <div><dt>Trạng thái thanh toán</dt><dd>{{ $order->payment_status_label }}</dd></div>
            <div><dt>Tổng tiền</dt><dd><strong>{{ number_format($order->total_price, 0, ',', '.') }}₫</strong></dd></div>
        </dl>
        <div class="form-actions success-card__actions">
            <a href="{{ route('orders.show', $order) }}" class="btn btn-primary" data-stop-countdown>Xem đơn hàng <x-icon name="arrow-right" /></a>
            <a href="{{ route('products.index') }}" class="btn btn-secondary" data-stop-countdown>Tiếp tục mua sắm</a>
        </div>
        <p class="success-card__return"><span data-countdown hidden>Quay lại trang chủ trong <span data-countdown-seconds>5</span>s</span><a class="text-link" href="{{ route('home') }}" data-stop-countdown>Quay lại trang chủ</a></p>
    </section>
</div>
@endsection
