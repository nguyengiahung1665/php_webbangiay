@extends('layouts.app')

@section('title', 'Đơn hàng của tôi')

@section('content')
<div class="container page-shell">
    <ul class="breadcrumb"><li><a href="{{ route('home') }}">Trang chủ</a></li><li>Đơn hàng</li></ul>
    <header class="page-header"><div><p class="eyebrow">Lịch sử mua sắm</p><h1 class="page-title">ĐƠN HÀNG CỦA TÔI</h1><p class="page-subtitle">Theo dõi trạng thái và xem lại sản phẩm đã đặt.</p></div></header>

    <nav class="order-actions" aria-label="Lọc đơn hàng">
        @foreach(['all' => 'Tất cả', 'shipping' => 'Đang giao', 'delivered' => 'Đã giao', 'cancelled' => 'Đơn đã hủy'] as $tab => $label)
            <a href="{{ route('orders.index', $tab === 'all' ? [] : ['tab' => $tab]) }}" @if(request('tab', 'all') === $tab) aria-current="page" @endif class="btn btn-{{ request('tab', 'all') === $tab ? 'primary' : 'secondary' }} btn-sm">{{ $label }}</a>
        @endforeach
    </nav>
    @if($orders->isNotEmpty())
        <div class="table-wrap shop-order-list" tabindex="0" role="region" aria-label="Lịch sử đơn hàng"><table><thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Sản phẩm</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead><tbody>
            @foreach($orders as $order)
                <tr><td><strong>{{ $order->order_code }}</strong></td><td>{{ $order->created_at->format('d/m/Y H:i') }}</td><td>{{ $order->items->pluck('product_name')->implode(', ') }}</td><td><strong>{{ number_format($order->total_price) }}₫</strong></td><td><span class="status-badge status-{{ $order->status }}">{{ $order->status_label }}</span>@if($order->completed_at)<br><small>{{ $order->completed_at->format('d/m/Y H:i') }}</small>@elseif($order->cancelled_at)<br><small>{{ $order->cancelled_at->format('d/m/Y H:i') }} · {{ $order->cancellation_reason }}</small>@endif</td><td><a href="{{ route('orders.show', $order->id) }}" class="btn btn-secondary btn-sm">Xem chi tiết <x-icon name="arrow-right" size="14" /></a>@if($order->canReorder()) @include('orders.reorder') @endif</td></tr>
            @endforeach
        </tbody></table></div>
        {{ $orders->links('partials.pagination') }}
    @else
        <div class="empty-state"><div class="empty-state__icon"><x-icon name="package" size="32" /></div><h2>Chưa có đơn hàng</h2><p>Đơn hàng sau khi đặt sẽ xuất hiện tại đây để bạn tiện theo dõi.</p><a href="{{ route('products.index') }}" class="btn btn-primary">Bắt đầu mua sắm</a></div>
    @endif
</div>
@endsection
