@extends('admin.layouts.admin')
@section('title', 'Chi tiết người dùng')
@section('content')
<div class="page-header"><h2>{{ $user->name }}</h2><a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Danh sách người dùng</a></div>
<div class="card">
    <p>{{ $user->email }} · {{ $user->is_admin ? 'Admin' : 'Khách hàng' }} · {{ $user->locked_at ? 'Đã khóa' : 'Hoạt động' }}</p>
    <p>Tạo {{ $user->created_at->format('d/m/Y H:i') }} · Đăng nhập gần nhất {{ $user->last_login_at?->format('d/m/Y H:i') ?? '—' }}</p>
    <p>{{ $user->orders_count }} đơn · {{ number_format($user->confirmed_total ?? 0) }}₫ từ đơn hoàn thành hai phía</p>
    <p>Cấp hiện tại {{ $tier?->name ?? 'Thành viên' }}</p>
    @if(!$user->is_admin)
        <form method="POST" action="{{ route('admin.users.lock', $user) }}">@csrf
            <input type="hidden" name="locked" value="{{ $user->locked_at ? 0 : 1 }}">
            <button class="btn btn-secondary">{{ $user->locked_at ? 'Mở khóa tài khoản' : 'Khóa tài khoản' }}</button>
        </form>
    @endif
</div>
<div class="card">
    <h3>Lịch sử mua hàng</h3>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Đơn hàng của người dùng"><table><thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Trạng thái</th><th>Tổng</th></tr></thead><tbody>
        @foreach($orders as $order)<tr><td><a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_code }}</a></td><td>{{ $order->created_at->format('d/m/Y') }}</td><td>{{ $order->status_label }}</td><td>{{ number_format($order->total_price) }}₫</td></tr>@endforeach
    </tbody></table></div>{{ $orders->links() }}
</div>
@endsection
