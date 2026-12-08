@extends('layouts.app')

@section('title', 'Chuyển khoản thanh toán đơn hàng')

@section('content')
<div class="container page-shell transfer-page">
    <a class="text-link transfer-back" href="{{ route('orders.show', $order) }}">Xem đơn hàng {{ $order->order_code }}</a>
    <header class="transfer-heading">
        <h1 class="page-title">Chuyển khoản thanh toán đơn hàng</h1>
        <span class="badge badge-yellow">{{ $payment->label }}</span>
    </header>
    @if($payment->acceptsTransferFor($order))
        <p class="page-subtitle">Giữ hàng đến {{ $payment->expires_at?->timezone('Asia/Ho_Chi_Minh')->format('H:i · d/m/Y') ?? 'khi cửa hàng xử lý' }}.</p>
        <div class="transfer-layout">
            <section class="panel transfer-scan" aria-label="Quét mã ngân hàng">
                @if($image)
                    <figure>
                        <img src="{{ $image }}" width="285" height="285" alt="Mã VietQR cho đơn {{ $order->order_code }}">
                        <figcaption>Quét mã bằng ứng dụng ngân hàng</figcaption>
                    </figure>
                @else
                    <p>Chuyển khoản thủ công theo thông tin nhận tiền.</p>
                @endif
            </section>
            <section class="panel transfer-info" aria-labelledby="transfer-details-title" data-transfer-copy>
                <h2 id="transfer-details-title">Thông tin nhận tiền</h2>
                <dl class="transfer-values">
                    <div><dt>Ngân hàng</dt><dd>{{ $payment->bank_snapshot['bank_name'] ?? '—' }}</dd></div>
                    <div><dt>Chủ tài khoản</dt><dd>{{ $payment->bank_snapshot['account_name'] ?? '—' }}</dd></div>
                    <div><dt>Số tài khoản</dt><dd><span>{{ $payment->bank_snapshot['account_number'] ?? '—' }}</span><button hidden type="button" class="btn btn-secondary btn-sm" data-copy-value="{{ $payment->bank_snapshot['account_number'] ?? '' }}">Sao chép số tài khoản</button></dd></div>
                    <div><dt>Số tiền</dt><dd><strong>{{ number_format($payment->expected_amount, 0, ',', '.') }}₫</strong><button hidden type="button" class="btn btn-secondary btn-sm" data-copy-value="{{ $payment->expected_amount }}">Sao chép số tiền</button></dd></div>
                    <div><dt>Nội dung</dt><dd><code>{{ $payment->reference }}</code><button hidden type="button" class="btn btn-secondary btn-sm" data-copy-value="{{ $payment->reference }}">Sao chép nội dung</button></dd></div>
                </dl>
                <p class="transfer-copy-status" data-copy-status role="status"></p>
            </section>
        </div>
        <section class="panel transfer-instructions" aria-labelledby="transfer-guide-title">
            <h2 id="transfer-guide-title">Các bước chuyển khoản</h2>
            <ol>
                <li>Mở ứng dụng ngân hàng.</li>
                <li>Quét QR hoặc nhập thông tin nhận tiền.</li>
                <li>Kiểm tra đúng tài khoản, số tiền và nội dung.</li>
                <li>Thực hiện chuyển khoản.</li>
                <li>Chụp màn hình giao dịch thành công.</li>
                <li>Tải ảnh lên để SneakerShop kiểm tra.</li>
            </ol>
        </section>
        <section class="panel transfer-receipt" aria-labelledby="transfer-receipt-title" data-transfer-status="{{ route('orders.transfer.status', $order, absolute: false) }}">
            <h2 id="transfer-receipt-title">Xác nhận đã chuyển khoản</h2>
            <p>Sau khi chuyển khoản thành công, hãy tải ảnh màn hình giao dịch lên để SneakerShop kiểm tra.</p>
            @if($payment->status === 'awaiting_verification')
                <p class="transfer-notice">Thông tin chuyển khoản đã được tiếp nhận và đang chờ xác minh.</p>
            @endif
            @if($receipt)
                <div class="transfer-notice">
                    <p>{{ $receipt->rejected_at ? 'Nhân viên đã từ chối biên lai này. Bạn có thể gửi ảnh giao dịch khác.' : \App\Models\OrderPaymentReceipt::LABELS[$receipt->result] }}</p>
                    <a class="text-link" href="{{ route('orders.transfer.receipts.show', [$order, $receipt]) }}">Xem ảnh đã gửi</a>
                </div>
            @endif
            <form method="POST" action="{{ route('orders.transfer.receipts.store', $order) }}" enctype="multipart/form-data" data-image-preview data-submit-lock="Đang kiểm tra ảnh…">
                @csrf
                <div class="form-group">
                    <label for="transfer-image">Chọn ảnh giao dịch</label>
                    <input id="transfer-image" class="form-control" type="file" name="receipt" accept="image/jpeg,image/png,image/webp" aria-describedby="transfer-image-help" required>
                    <small id="transfer-image-help">JPEG, PNG hoặc WebP, tối đa 5 MB.</small>
                    @error('receipt')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                </div>
                <img class="upload-preview transfer-preview" alt="Xem trước ảnh giao dịch" hidden>
                <button type="button" class="btn btn-secondary btn-sm" data-clear-image hidden>Bỏ ảnh đã chọn</button>
                <label class="check-row transfer-manual-review"><input type="checkbox" name="manual_review" value="1"> Gửi nhân viên kiểm tra nếu hệ thống chưa đọc được hoặc thông tin không khớp</label>
                @error('manual_review')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                <div class="form-actions"><button type="submit" class="btn btn-primary">Gửi xác nhận chuyển khoản</button></div>
            </form>
        </section>
    @else
        <section class="panel transfer-receipt">
            <h2>Đơn không còn nhận chuyển khoản</h2>
            <p>Nếu đã chuyển tiền, hãy <a class="text-link" href="{{ route('support.index') }}">liên hệ cửa hàng</a> để đối soát.</p>
            @if($receipt)<a class="text-link" href="{{ route('orders.transfer.receipts.show', [$order, $receipt]) }}">Xem ảnh đã gửi</a>@endif
        </section>
    @endif
</div>
@endsection
