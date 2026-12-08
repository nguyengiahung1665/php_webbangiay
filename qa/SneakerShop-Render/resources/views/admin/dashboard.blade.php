@extends('admin.layouts.admin')
@section('title', 'Dashboard')
@section('content')
<h2 class="dashboard-section-heading">Tổng quan cửa hàng</h2>
<div class="stat-grid">
    @foreach($cards as $label => $value)
        <div class="stat-card"><div class="label">{{ $label }}</div><div class="value">{{ $value }}</div></div>
    @endforeach
</div>
<div class="dashboard-columns">
    <section class="chart-wrap"><h3>Doanh thu 7 ngày gần nhất</h3><canvas id="revenueChart" height="145" role="img" aria-label="Biểu đồ doanh thu 7 ngày"></canvas></section>
    <section class="card"><h3>Đơn hàng theo trạng thái</h3>
        @foreach($orderCounts as $label => $count)<p class="summary-line"><span>{{ $label }}</span><strong>{{ $count }}</strong></p>@endforeach
    </section>
</div>

<h2 class="dashboard-section-heading">Truy cập cửa hàng</h2>
<div class="stat-grid">
    @foreach(['Xem hôm nay' => $viewCounts->today, 'Xem tuần này' => $viewCounts->week, 'Xem tháng này' => $viewCounts->month,
        'Phiên tháng này' => $audience->visits, 'Trình duyệt ước tính' => $audience->visitors,
        'Trình duyệt guest' => $audience->guests, 'Tài khoản đã truy cập' => $audience->customers] as $label => $value)
        <div class="stat-card"><div class="label">{{ $label }}</div><div class="value">{{ $value ?? 0 }}</div></div>
    @endforeach
</div>
<div class="dashboard-columns">
    <section class="chart-wrap"><h3>Lượt xem 7 ngày gần nhất</h3><canvas id="visitorChart" height="145" role="img" aria-label="Biểu đồ lượt xem 7 ngày"></canvas></section>
    <section class="card">
        <h3>Trang phổ biến tháng này</h3>
        @forelse($pages as $page)<p class="summary-line"><span>{{ $page->path }}</span><strong>{{ $page->total }}</strong></p>@empty<p>Chưa có lượt xem.</p>@endforelse
        <h3>Sản phẩm được xem nhiều</h3>
        @forelse($products as $product)<p class="summary-line"><span>{{ $product->name }}</span><strong>{{ $product->total }}</strong></p>@empty<p>Chưa có lượt xem sản phẩm.</p>@endforelse
    </section>
</div>
<div class="card">
    <h3>Đơn hàng gần đây</h3>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Đơn hàng gần đây"><table><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Tổng tiền</th><th>Trạng thái</th><th>Ngày</th><th></th></tr></thead><tbody>
        @foreach($recentOrders as $order)
            <tr><td>{{ $order->order_code }}</td><td>{{ $order->full_name }}</td><td>{{ number_format($order->total_price) }}₫</td>
                <td><span class="badge badge-{{ $order->status_color }}">{{ $order->status_label }}</span></td><td>{{ $order->created_at->format('d/m/Y') }}</td>
                <td><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-primary">Xem</a></td></tr>
        @endforeach
    </tbody></table></div>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (!window.Chart) return;
    const labels = @json($labels);
    const series = [
        ['revenueChart', 'Doanh thu (₫)', @json($revenueData)],
        ['visitorChart', 'Lượt xem', @json($visitTrend)],
    ];
    for (const [id, label, data] of series) {
        new window.Chart(document.getElementById(id), {
            type:'line', data:{labels, datasets:[{label, data, borderColor:'#d93552', tension:.25}]},
            options:{responsive:true, animation: !window.matchMedia('(prefers-reduced-motion: reduce)').matches, scales:{y:{beginAtZero:true}}}
        });
    }
});
</script>
@endpush
