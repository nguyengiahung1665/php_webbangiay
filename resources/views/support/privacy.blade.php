@extends('layouts.app')
@section('title', 'Quyền riêng tư')
@section('content')
<div class="container page-shell">
    <h1 class="page-title">Quyền riêng tư</h1>
    <p>Cửa hàng thống kê lượt xem catalog bằng mã trình duyệt ngẫu nhiên, phiên, đường dẫn sản phẩm và nhóm thiết bị. Số khách duy nhất là ước tính theo trình duyệt. Lượt xem thống kê được lưu 90 ngày.</p>
    <form method="POST" action="{{ route('privacy.preference') }}">@csrf
        <input type="hidden" name="opt_out" value="{{ request()->cookie('visit_opt_out') === '1' ? 0 : 1 }}">
        <button class="btn btn-secondary">{{ request()->cookie('visit_opt_out') === '1' ? 'Bật thống kê cho trình duyệt này' : 'Tắt thống kê cho trình duyệt này' }}</button>
    </form>
    <p><a href="{{ route('support.index') }}">Cách cửa hàng lưu lịch sử hỗ trợ</a></p>
</div>
@endsection
