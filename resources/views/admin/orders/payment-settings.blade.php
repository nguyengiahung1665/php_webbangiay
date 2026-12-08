@extends('admin.layouts.admin')
@section('title', 'Cấu hình chuyển khoản')
@section('content')
<section class="card payment-settings">
    <h2>Thông tin nhận chuyển khoản</h2>
    <p class="page-subtitle">Thông tin được chốt theo từng đơn. Đặt hạn giữ hàng đủ để cửa hàng đối soát sao kê.</p>
    <form method="POST" action="{{ route('admin.payments.save') }}" data-submit-lock="Đang lưu…">
        @csrf
        <div class="form-grid">
            <div class="form-group"><label for="bank-name">Ngân hàng</label><input id="bank-name" class="form-control" name="bank_name" maxlength="100" value="{{ old('bank_name', $settings->bank_name) }}"></div>
            <div class="form-group"><label for="account-name">Chủ tài khoản</label><input id="account-name" class="form-control" name="account_name" maxlength="120" value="{{ $settings->account_name }}"></div>
            <div class="form-group"><label for="account-number">Số tài khoản</label><input id="account-number" class="form-control" name="account_number" inputmode="numeric" maxlength="30" value="{{ $settings->account_number }}"></div>
            <div class="form-group"><label for="hold-minutes">Giữ hàng trong bao nhiêu phút</label><input id="hold-minutes" class="form-control" type="number" name="hold_minutes" min="5" max="10080" value="{{ old('hold_minutes', $settings->hold_minutes) }}"></div>
            <div class="form-group">
                <label for="vietqr-bin">Mã BIN VietQR (tùy chọn)</label>
                <input id="vietqr-bin" class="form-control" name="vietqr_bin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" value="{{ old('vietqr_bin', $settings->vietqr_bin) }}" aria-describedby="vietqr-help">
                <small id="vietqr-help">Nhập mã BIN 6 chữ số của chính ngân hàng nhận tiền. Bỏ trống để hướng dẫn nhập thông tin thủ công.</small>
            </div>
        </div>
        @if($errors->any())<ul class="field-error" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
        <label class="check-row"><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings->enabled))> Mở chuyển khoản ở checkout</label>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Lưu cấu hình</button><a class="btn btn-secondary" href="{{ route('admin.orders.index') }}">Về đơn hàng</a></div>
    </form>
</section>
@endsection
