@extends('admin.layouts.admin')

@section('title', 'Quản lý Người dùng')

@section('content')
    <div class="page-header">
        <h2>👤 Quản lý Người dùng</h2>
    </div>

    <div class="card">
        <form method="GET" class="order-actions">
            <input name="q" class="form-control" value="{{ request('q') }}" placeholder="Tên hoặc email" aria-label="Tìm người dùng">
            <select name="role" class="form-control" aria-label="Vai trò">
                <option value="">Mọi vai trò</option><option value="admin" @selected(request('role') === 'admin')>Admin</option><option value="customer" @selected(request('role') === 'customer')>Khách hàng</option>
            </select>
            <select name="state" class="form-control" aria-label="Trạng thái">
                <option value="">Mọi trạng thái</option><option value="active" @selected(request('state') === 'active')>Hoạt động</option><option value="locked" @selected(request('state') === 'locked')>Đã khóa</option>
            </select>
            <button class="btn btn-primary">Lọc</button>
        </form>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách người dùng">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên</th>
                        <th>Email</th>
                        <th>SĐT</th>
                        <th>Địa chỉ</th>
                        <th>Admin</th>
                        <th>Ngày tạo</th><th>Trạng thái</th><th>Số đơn</th><th>Tổng hoàn thành</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td>{{ $user->id }}</td>
                            <td style="font-weight: 500;"><a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a></td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->phone ?? '—' }}</td>
                            <td style="font-size: 13px; max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                                {{ $user->address ?? '—' }}</td>
                            <td>
                                <span class="badge badge-{{ $user->is_admin ? 'green' : 'yellow' }}">
                                    {{ $user->is_admin ? 'Admin' : 'User' }}
                                </span>
                            </td>
                            <td style="font-size: 13px; color: #666;">{{ $user->created_at->format('d/m/Y') }}</td><td>{{ $user->locked_at ? 'Đã khóa' : 'Hoạt động' }}</td><td>{{ $user->orders_count }}</td><td>{{ number_format($user->confirmed_total ?? 0) }}₫</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $users->links() }}</div>
    </div>
@endsection