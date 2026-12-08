@extends('admin.layouts.admin')
@section('title', 'Nhập kho')
@section('content')
<div class="card">
    <h2>Chưa kích hoạt Nhập kho</h2>
    <p>Cơ sở dữ liệu này chưa có bảng phiếu nhập. Không có tồn kho nào bị thay đổi. Vui lòng liên hệ người quản trị để triển khai cập nhật hoặc mở bản QA để dùng thử.</p>
    <a class="btn btn-secondary" href="{{ route('admin.products.index') }}">Về danh sách sản phẩm</a>
</div>
@endsection