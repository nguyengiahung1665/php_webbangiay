@extends('layouts.app')

@section('title', 'Tài khoản của tôi')

@section('content')
@php $passwordTab = $errors->hasAny(['current_password', 'new_password', 'new_password_confirmation']); @endphp
<div class="container page-shell">
    <ul class="breadcrumb"><li><a href="{{ route('home') }}">Trang chủ</a></li><li>Tài khoản</li></ul>
    <nav class="membership-links" aria-label="Tài khoản">
        <a href="{{ route('profile.index') }}" aria-current="page">Thông tin cá nhân</a>
        <a href="{{ route('orders.index') }}">Đơn hàng của tôi</a>
        <a href="{{ route('orders.index', ['tab'=>'shipping']) }}">Đang giao</a>
        <a href="{{ route('orders.index', ['tab'=>'delivered']) }}">Đã giao</a>
        <a href="{{ route('orders.index', ['tab'=>'cancelled']) }}">Đã hủy</a>
        <a href="{{ route('wishlist.index') }}">Yêu thích</a>
        <a href="{{ route('loyalty.index') }}">Khách hàng thân thiết</a>
        <a href="{{ route('loyalty.index') }}#lich-su-uu-dai">Lịch sử ưu đãi</a>
        <a href="{{ route('support.index') }}">Hỗ trợ</a>
    </nav>
    <header @class(['membership-banner', 'membership-banner--vip' => $tier?->is_vip])>
        <p>SneakerShop Membership</p>
        <h1>{{ $tier?->name ?? 'Thành viên' }}</h1>
        @if($tier?->is_vip)<span class="membership-vip">VIP</span>@endif
        <p>Mỗi bước đi, một dấu ấn.</p>
    </header>
    <section class="membership-identity" aria-label="Thông tin hội viên">
        <x-account-avatar :user="$user" large />
        <div><h2>{{ $user->name }}</h2><p>{{ $user->email }} @if($user->phone) · {{ $user->phone }} @endif</p><p>Tham gia {{ $user->created_at?->format('d/m/Y') }}</p></div>
        <a class="btn btn-primary" href="#chinh-sua-ho-so">Chỉnh sửa hồ sơ</a>
    </section>
    <dl class="membership-stats">
        <div><dt>Đơn hoàn thành</dt><dd>{{ $completed }}</dd></div>
        <div><dt>Chi tiêu đủ điều kiện</dt><dd>{{ number_format($stats->spend) }}₫</dd></div>
        <div><dt>Sản phẩm yêu thích</dt><dd>{{ $wishCount }}</dd></div>
        <div><dt>Đơn đang xử lý</dt><dd>{{ $processing }}</dd></div>
    </dl>
    <section class="membership-benefits" aria-label="Quyền lợi và tiến độ">
        @if($tier && $tier->discount_value)
            <span class="badge badge-green">Ưu đãi {{ $tier->discount_type === 'percent' ? $tier->discount_value.'%' : number_format($tier->discount_value).'₫' }}</span>
        @endif
        @if($next)
            <span>Cấp tiếp theo <strong>{{ $next->name }}</strong> · {{ min($stats->orders, $next->min_orders) }}/{{ $next->min_orders }} đơn · {{ number_format(min($stats->spend, $next->min_spend)) }}/{{ number_format($next->min_spend) }}₫</span>
        @endif
        <a href="{{ route('loyalty.index') }}">Xem quyền lợi</a>
    </section>

    <div class="profile-shell" id="chinh-sua-ho-so" data-profile-tabs>
        <nav class="profile-menu" aria-label="Cài đặt tài khoản">
            <button type="button" class="profile-tab {{ $passwordTab ? '' : 'is-active' }}" data-profile-tab="personal">Cập nhật thông tin cá nhân</button>
            <button type="button" class="profile-tab {{ $passwordTab ? 'is-active' : '' }}" data-profile-tab="password">Đổi mật khẩu</button>
            <a href="{{ route('orders.index') }}">Đơn hàng của tôi</a>
            <a href="{{ route('wishlist.index') }}">Sản phẩm yêu thích</a>
        </nav>

        <div class="profile-panel">
            <section class="profile-section" data-profile-section="personal" {{ $passwordTab ? 'hidden' : '' }}>
                <h2>Ảnh đại diện</h2>
                <div class="membership-avatar-editor">
                    <form method="POST" action="{{ route('profile.avatar.store') }}" enctype="multipart/form-data" data-image-preview data-submit-lock="Đang tải ảnh…">
                        @csrf
                        <label for="avatar">Ảnh JPEG, PNG hoặc WebP, tối đa 3 MB</label>
                        <input class="form-control" id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                        <img class="upload-preview" alt="Xem trước ảnh đại diện" hidden>
                        @error('avatar')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        <button type="submit" class="btn btn-primary">Lưu ảnh đại diện</button>
                    </form>
                    @if($user->avatar_path)
                        <form method="POST" action="{{ route('profile.avatar.destroy') }}">@csrf @method('DELETE')<button class="btn btn-secondary" type="submit">Về ảnh mặc định</button></form>
                    @endif
                </div>
                <h2>Thông tin cá nhân</h2>
                <form method="POST" action="{{ route('profile.update') }}" data-validate novalidate>@csrf
                    <div class="form-grid">
                        <div class="form-group span-2"><label for="name">Họ và tên *</label><input id="name" type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required data-required-message="Họ và tên là bắt buộc.">@error('name')<span class="field-error">{{ $message }}</span>@enderror<span class="field-error" data-error-for="name" hidden></span></div>
                        <div class="form-group"><label for="email">Email</label><input id="email" type="email" class="form-control" value="{{ $user->email }}" disabled></div>
                        <div class="form-group"><label for="phone">Số điện thoại *</label><input id="phone" type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}" required data-required-message="Vui lòng nhập số điện thoại.">@error('phone')<span class="field-error">{{ $message }}</span>@enderror<span class="field-error" data-error-for="phone" hidden></span></div>
                        <div class="form-group span-2"><label>Giới tính *</label><div class="form-actions">@foreach(['male' => 'Nam', 'female' => 'Nữ', 'other' => 'Không xác định'] as $value => $label)<label class="check-row"><input type="radio" name="gender" value="{{ $value }}" @checked(old('gender', $user->gender ?? 'other') === $value)> {{ $label }}</label>@endforeach</div>@error('gender')<span class="field-error">{{ $message }}</span>@enderror</div>
                        <div class="form-group"><label for="province_code">Tỉnh / Thành phố *</label><select id="province_code" name="province_code" class="form-control @error('province_code') is-invalid @enderror" required data-selected="{{ old('province_code', $user->province_code) }}" data-required-message="Vui lòng chọn tỉnh/thành phố."><option value="">Chọn tỉnh/thành phố</option></select>@error('province_code')<span class="field-error">{{ $message }}</span>@enderror<span class="field-error" data-error-for="province_code" hidden></span></div>
                        <div class="form-group"><label for="ward_code">Phường / Xã *</label><select id="ward_code" name="ward_code" class="form-control @error('ward_code') is-invalid @enderror" required data-selected="{{ old('ward_code', $user->ward_code) }}" data-required-message="Vui lòng chọn phường/xã." disabled><option value="">Chọn phường/xã</option></select>@error('ward_code')<span class="field-error">{{ $message }}</span>@enderror<span class="field-error" data-error-for="ward_code" hidden></span></div>
                        <div class="form-group span-2"><label for="address_detail">Địa chỉ chi tiết *</label><input id="address_detail" type="text" name="address_detail" class="form-control @error('address_detail') is-invalid @enderror" value="{{ old('address_detail', $user->address_detail) }}" placeholder="Số nhà, tên đường..." required data-required-message="Vui lòng nhập địa chỉ chi tiết.">@error('address_detail')<span class="field-error">{{ $message }}</span>@enderror<span class="field-error" data-error-for="address_detail" hidden></span></div>
                    </div>
                    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                </form>
            </section>

            <section class="profile-section" data-profile-section="password" {{ $passwordTab ? '' : 'hidden' }}>
                <h2>Đổi mật khẩu</h2>
                <form method="POST" action="{{ route('profile.password') }}" data-validate novalidate>@csrf
                    @foreach([['current_password','Mật khẩu hiện tại','Vui lòng nhập mật khẩu hiện tại.'],['new_password','Mật khẩu mới','Vui lòng nhập mật khẩu mới.'],['new_password_confirmation','Xác nhận mật khẩu mới','Vui lòng xác nhận mật khẩu mới.']] as [$field,$label,$requiredMessage])
                        <div class="form-group"><label for="{{ $field }}">{{ $label }} *</label><input id="{{ $field }}" type="password" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror" required {{ $field === 'new_password' ? 'minlength=6' : '' }} data-required-message="{{ $requiredMessage }}">@error($field)<span class="field-error">{{ $message }}</span>@enderror<span class="field-error" data-error-for="{{ $field }}" hidden></span></div>
                    @endforeach
                    <button type="submit" class="btn btn-primary">Đổi mật khẩu</button>
                </form>
            </section>
        </div>
    </div>
</div>
<script id="vietnam-addresses-data" type="application/json">{!! json_encode($locations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-profile-tab]').forEach(button => button.addEventListener('click', () => {
    document.querySelectorAll('[data-profile-tab]').forEach(tab => tab.classList.toggle('is-active', tab === button));
    document.querySelectorAll('[data-profile-section]').forEach(section => section.hidden = section.dataset.profileSection !== button.dataset.profileTab);
}));
</script>
@endpush
