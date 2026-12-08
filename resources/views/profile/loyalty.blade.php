@extends('layouts.app')
@section('title', 'Khách hàng thân thiết')
@section('content')
<div class="container page-shell">
    <h1 class="page-title">Khách hàng thân thiết</h1>
    <section class="panel">
        <h2>{{ $tier?->name ?? 'Thành viên' }}</h2>
        <p>{{ $stats->orders }} đơn hoàn thành · {{ number_format($stats->spend) }}₫ tiền sản phẩm sau ưu đãi</p>
        @if($tier?->discount_value)
            <p>Ưu đãi {{ number_format($tier->discount_value) }}{{ $tier->discount_type === 'percent' ? '%' : '₫' }} @if($tier->max_discount)· tối đa {{ number_format($tier->max_discount) }}₫@endif</p>
        @else
            <p>Chưa có ưu đãi theo hạng.</p>
        @endif
        @if($next)
            <p>Đến cấp {{ $next->name }} cần thêm {{ max(0, $next->min_orders - $stats->orders) }} đơn và {{ number_format(max(0, $next->min_spend - $stats->spend)) }}₫.</p>
        @endif
        <p>Điều kiện tích lũy là đơn được cửa hàng và khách xác nhận. Số tiền tích lũy tính theo hàng hóa đã thanh toán, trừ phí giao.</p>
    </section>
    <h2 id="lich-su-uu-dai">Lịch sử ưu đãi theo hạng</h2>
    @forelse($benefits as $order)
        <p><a href="{{ route('orders.show', $order) }}">{{ $order->order_code }}</a> · {{ $order->pricing_snapshot['name'] }} · giảm {{ number_format($order->discount_total) }}₫</p>
    @empty
        <p>Chưa sử dụng ưu đãi theo hạng.</p>
    @endforelse
    {{ $benefits->links('partials.pagination') }}
</div>
@endsection
