@extends('admin.layouts.admin')
@section('title', 'Nhập kho')
@section('content')
<div class="page-header"><h2>Phiếu nhập kho</h2><a class="btn btn-primary" href="{{ route('admin.stock-receipts.create') }}">+ Tạo phiếu</a></div>
<div class="card">
    <form method="get" style="display:flex;gap:8px;flex-wrap:wrap">
        <label>Tra theo SKU <input class="form-control" type="search" name="sku" maxlength="100" value="{{ $sku }}" placeholder="Mã SKU chính xác"></label>
        <button class="btn btn-secondary" type="submit">Tìm</button>
    </form>
    <div style="overflow-x:auto"><table class="table">
        <thead><tr><th>Mã phiếu</th><th>Nhà cung cấp</th><th>Ngày nhận</th><th>Số chứng từ</th><th>Trạng thái</th></tr></thead>
        <tbody>@forelse($receipts as $receipt)
        <tr><td><a href="{{ route('admin.stock-receipts.show', $receipt->id) }}">PN-{{ $receipt->id }}</a></td><td>{{ $receipt->supplier }}</td><td>{{ $receipt->received_on }}</td><td>{{ $receipt->reference ?: '—' }}</td><td>{{ $receipt->confirmed_at ? 'Đã xác nhận' : 'Nháp' }}</td></tr>
        @empty<tr><td colspan="5">Chưa có phiếu phù hợp.</td></tr>@endforelse</tbody>
    </table></div>
    {{ $receipts->links() }}
</div>
@endsection
