@extends('admin.layouts.admin')
@section('title', 'Khách hàng thân thiết')
@section('content')
<div class="card">
    <h3>Cấu hình cấp</h3>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Cấp độ và khách hàng thân thiết"><table><thead><tr><th>Cấp</th><th>Ưu tiên</th><th>Đơn</th><th>Chi tiêu</th><th></th></tr></thead><tbody>
        @foreach($tiers as $tier)<tr><td>{{ $tier->name }}</td><td>{{ $tier->priority }}</td><td>{{ $tier->min_orders }}</td><td>{{ number_format($tier->min_spend) }}₫</td><td><a href="{{ route('admin.loyalty.index', ['edit' => $tier->id]) }}">Sửa</a></td></tr>@endforeach
    </tbody></table></div>
    @if($errors->any())<ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    <form method="POST" action="{{ route('admin.loyalty.save', $editing->exists ? $editing : []) }}" class="manage-form">
        @csrf
        <label>Tên cấp <input class="form-control" name="name" maxlength="60" required value="{{ old('name', $editing->name) }}"></label>
        <label>Thứ tự ưu tiên <input class="form-control" name="priority" type="number" min="0" required value="{{ old('priority', $editing->priority) }}"></label>
        <label>Đơn hoàn thành tối thiểu <input class="form-control" name="min_orders" type="number" min="0" required value="{{ old('min_orders', $editing->min_orders ?? 0) }}"></label>
        <label>Chi tiêu tối thiểu <input class="form-control" name="min_spend" type="number" min="0" required value="{{ old('min_spend', $editing->min_spend ?? 0) }}"></label>
        @include('admin.benefits.value')
        @if(\Illuminate\Support\Facades\Schema::hasColumn('loyalty_tiers', 'is_vip'))
        <label class="check-row"><input type="hidden" name="is_vip" value="0"><input type="checkbox" name="is_vip" value="1" @checked(old('is_vip', $editing->is_vip))> Giao diện VIP cho cấp này</label>
        @endif
        <div class="order-actions"><button class="btn btn-primary">Lưu cấp</button>@if($editing->exists)<a class="btn btn-secondary" href="{{ route('admin.loyalty.index') }}">Tạo cấp khác</a>@endif</div>
    </form>
</div>
<div class="card">
    <h3>Khách theo cấp</h3>
    <form class="order-actions"><select class="form-control" name="tier" aria-label="Cấp"><option value="">Tất cả</option>
        @foreach(collect(['Thành viên'])->merge($tiers->pluck('name'))->unique() as $name)<option value="{{ $name }}" @selected(request('tier') === $name)>{{ $name }}</option>@endforeach
    </select><button class="btn btn-primary">Lọc</button></form>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Cấp độ và khách hàng thân thiết"><table><thead><tr><th>Khách</th><th>Cấp</th><th>Đơn hoàn thành</th><th>Chi tiêu đủ điều kiện</th></tr></thead><tbody>
        @foreach($customers as $customer)<tr><td><a href="{{ route('admin.users.show', $customer->id) }}">{{ $customer->name }}</a></td><td>{{ $customer->tier_name ?? 'Thành viên' }}</td><td>{{ $customer->order_count ?? 0 }}</td><td>{{ number_format($customer->spend ?? 0) }}₫</td></tr>@endforeach
    </tbody></table></div>{{ $customers->links() }}
</div>
<div class="card"><h3>Lịch sử thay đổi cấp do hoàn thành đơn</h3>
    @foreach($history as $event)<p>{{ $event->name }} · {{ $event->tier_before }} → {{ $event->tier_after }} · {{ $event->created_at }}</p>@endforeach
    {{ $history->links() }}
</div>
<div class="card"><h3>Lịch sử dùng quyền lợi</h3>
    @foreach($used as $order)<p><a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_code }}</a> · {{ $order->user?->name }} · {{ $order->pricing_snapshot['name'] }} · giảm {{ number_format($order->discount_total) }}₫</p>@endforeach
    {{ $used->links() }}
</div>
@endsection
