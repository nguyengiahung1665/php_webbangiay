@extends('admin.layouts.admin')
@section('title', 'Khuyến mãi và mã giảm giá')
@section('content')
<div class="card">
    <div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách khuyến mãi"><table><thead><tr><th>Chương trình</th><th>Mã</th><th>Lượt đã dùng</th><th>Trạng thái</th><th></th></tr></thead><tbody>
        @foreach($promotions as $promotion)
            <tr><td>{{ $promotion->name }}</td><td>{{ $promotion->code ?? 'Tự động' }}</td><td>{{ $promotion->redeemed_count }} / {{ $promotion->usage_limit ?? 'Không giới hạn' }}</td><td>{{ $promotion->active ? 'Bật' : 'Tạm dừng' }}</td><td><a href="{{ route('admin.promotions.index', ['edit' => $promotion->id]) }}">Sửa</a></td></tr>
        @endforeach
    </tbody></table></div>{{ $promotions->links() }}
</div>
<div class="card">
    <h3>{{ $editing->exists ? 'Sửa chương trình' : 'Tạo chương trình' }}</h3>
    @if($errors->any())<ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    <form method="POST" action="{{ route('admin.promotions.save', $editing->exists ? $editing : []) }}" class="manage-form">
        @csrf
        <label>Tên chương trình <input name="name" class="form-control" required maxlength="120" value="{{ old('name', $editing->name) }}"></label>
        <label>Mô tả <textarea name="description" class="form-control" maxlength="2000">{{ old('description', $editing->description) }}</textarea></label>
        <label>Mã giảm giá <input name="code" class="form-control" maxlength="40" placeholder="Để trống nếu tự động" value="{{ old('code', $editing->code) }}"></label>
        <label>Đơn tối thiểu <input name="min_order" type="number" min="0" required class="form-control" value="{{ old('min_order', $editing->min_order ?? 0) }}"></label>
        <label>Tổng lượt dùng <input name="usage_limit" type="number" min="1" class="form-control" value="{{ old('usage_limit', $editing->usage_limit) }}"></label>
        <label>Tối đa mỗi khách <input name="customer_limit" type="number" min="1" class="form-control" value="{{ old('customer_limit', $editing->customer_limit) }}"></label>
        <label>Khách đủ điều kiện <select name="audience" class="form-control">
            @foreach(['all'=>'Tất cả','new'=>'Chưa từng đặt hàng','loyal'=>'Có cấp thân thiết và đơn hoàn thành'] as $key=>$name)<option value="{{ $key }}" @selected(old('audience', $editing->audience ?? 'all') === $key)>{{ $name }}</option>@endforeach
        </select></label>
        @foreach($scopes as $field => [$name, $options])
            <label>{{ $name }} <select class="form-control" name="{{ $field }}[]" multiple size="4">
                @foreach($options as $id => $option)<option value="{{ $id }}" @selected(in_array($id, old($field, $editing->$field ?? [])))>{{ $option }}</option>@endforeach
            </select></label>
        @endforeach
        <p>Để trống phạm vi để áp dụng cho tất cả. Nếu chọn nhiều nhóm, sản phẩm cần thuộc từng nhóm đã chọn.</p>
        @include('admin.benefits.value')
        <div class="order-actions"><button class="btn btn-primary">Lưu chương trình</button>@if($editing->exists)<a class="btn btn-secondary" href="{{ route('admin.promotions.index') }}">Tạo chương trình khác</a>@endif</div>
    </form>
</div>
@endsection
