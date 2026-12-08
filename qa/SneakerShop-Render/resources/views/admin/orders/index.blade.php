@extends('admin.layouts.admin')

@section('title', 'Quản lý Đơn hàng')

@section('content')
    <div class="page-header audit-admin-actions">
        <div class="order-actions">
            <a class="btn btn-secondary" href="{{ route('admin.payments.transfers') }}">Thanh toán chuyển khoản</a>
            <a class="btn btn-secondary" href="{{ route('admin.payments.settings') }}">Cấu hình chuyển khoản</a>
        </div>
    </div>

    {{-- [SOCKET] Vùng thông báo realtime - script bên dưới sẽ chèn thẻ
    thông báo mới vào đây mỗi khi có đơn hàng mới, không cần F5 --}}
    <div id="realtime-order-alert"></div>

    <div class="card">
        <form method="GET" class="order-actions payment-filters">
            <select name="status" aria-label="Lọc theo trạng thái đơn" class="form-control" style="max-width: 200px;" onchange="this.form.submit()">
                <option value="">Tất cả trạng thái</option>
                @foreach(\App\Models\Order::LABELS as $status => $label)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>
                @endforeach
                <option value="both_confirmed" @selected(request('status') === 'both_confirmed')>Đã giao · đủ hai xác nhận</option>
            </select>
            <select name="payment_method" aria-label="Phương thức" class="form-control">
                <option value="">Mọi phương thức</option><option value="cod" @selected(request('payment_method') === 'cod')>COD</option><option value="bank_transfer" @selected(request('payment_method') === 'bank_transfer')>Chuyển khoản</option>
            </select>
            <select name="payment_status" aria-label="Trạng thái thanh toán" class="form-control">
                <option value="">Mọi trạng thái thanh toán</option>
                @foreach(\App\Models\OrderPayment::LABELS as $value => $label)<option value="{{ $value }}" @selected(request('payment_status') === $value)>{{ $label }}</option>@endforeach
            </select>
            <div class="audit-filter-buttons">
                <button class="btn btn-sm btn-primary" type="submit">Lọc</button>
                <a href="/admin/don-hang" class="btn btn-sm btn-secondary">Xóa bộ lọc</a>
            </div>
        </form>

        <p class="audit-table-hint">Cuộn ngang để xem thêm cột.</p>
        <div class="table-wrap audit-table-wrap" tabindex="0" role="region" aria-label="Danh sách đơn hàng">
            <table class="audit-data-table" role="table">
                <thead role="rowgroup">
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Thanh toán</th>
                        <th>Email</th>
                        <th>SĐT</th>
                        <th>Ngày đặt</th>
                        <th scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach($orders as $order)
                        <tr role="row">
                            <td role="cell" data-label="Mã đơn" style="font-weight: 600;">{{ $order->order_code }}</td>
                            <td role="cell" data-label="Khách hàng">{{ $order->full_name }}</td>
                            <td role="cell" data-label="Tổng tiền" style="font-weight: 600;">{{ number_format($order->total_price) }}₫</td>
                            <td role="cell" data-label="Trạng thái">
                                <span
                                    class="badge badge-{{ $order->status_color }}">
                                    {{ $order->status_label }}
                                </span>
                                @if($order->cancellation_reason)<br><small>{{ $order->cancellation_reason }}</small>@endif
                            </td>
                            <td role="cell" data-label="Thanh toán">{{ $order->payment_method_label }}<br><small>{{ $order->payment_status_label }}</small></td>
                            <td role="cell" data-label="Email" style="font-size: 13px;">{{ $order->email }}</td>
                            <td role="cell" data-label="SĐT">{{ $order->phone }}</td>
                            <td role="cell" data-label="Ngày đặt" style="font-size: 13px; color: #666;">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                            <td role="cell" data-label="Thao tác"><a href="/admin/don-hang/{{ $order->id }}" class="btn btn-sm btn-primary">Chi tiết</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $orders->links() }}</div>
    </div>

    {{-- [SOCKET] Lắng nghe kênh riêng "admin.orders" (xem routes/channels.php).
    Chỉ hoạt động khi đã cài & bật Reverb (BROADCAST_CONNECTION=reverb),
    còn không thì trang vẫn chạy bình thường, chỉ là không có realtime. --}}
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (!window.Echo) return; // Chưa cấu hình Reverb -> bỏ qua, không lỗi

                window.Echo.private('admin.orders')
                    .listen('.order.placed', (e) => {
                        const box = document.getElementById('realtime-order-alert');
                        const item = document.createElement('div');
                        item.className = 'alert alert-success';
                        item.style.cssText = 'margin-bottom: 12px; cursor: pointer;';
                        item.textContent = `🔔 Đơn hàng mới #${e.order_code} từ ${e.full_name} - ${Number(e.total_price).toLocaleString('vi-VN')}₫ lúc ${e.created_at}`;
                        item.addEventListener('click', () => { location.href = `/admin/don-hang/${Number(e.id)}`; });
                        box.prepend(item);
                    });
            });
        </script>
    @endpush
@endsection
