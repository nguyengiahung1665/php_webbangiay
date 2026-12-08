@if($order->payment)
    @php
        $payment = $order->payment;
        $bank = $order->payment_method === \App\Models\Order::BANK_TRANSFER;
        $receipt = $bank ? $payment->latestReceipt : null;
        $canVerify = $bank ? $payment->acceptsTransferFor($order)
            : $payment->status === 'pending' && in_array($order->status, ['shipping', 'delivered', 'completed'], true);
    @endphp
    <section class="order-payment" aria-label="Đối soát thanh toán">
        <h3>{{ $bank ? 'Thanh toán chuyển khoản' : 'Đối soát thanh toán' }}</h3>
        <p>{{ $order->payment_method_label }} · <strong>{{ $payment->label }}</strong></p>
        <dl>
            <dt>Số tiền cần nhận</dt><dd>{{ number_format($payment->expected_amount) }}₫</dd>
            @if($bank)<dt>Mã tham chiếu</dt><dd>{{ $payment->reference }}</dd>@endif
            @if($payment->verified_at)<dt>Đã xác nhận</dt><dd>{{ $payment->verified_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }} · {{ $payment->verifier?->name ?? '—' }}</dd>@endif
        </dl>
        @if($receipt)
            <h4>Biên lai mới nhất</h4>
            <dl>
                <dt>Ảnh giao dịch</dt><dd><a class="text-link" target="_blank" rel="noopener" href="{{ route('admin.payments.receipts.show', [$order, $receipt]) }}">Mở biên lai</a></dd>
                <dt>Thời gian gửi</dt><dd>{{ $receipt->uploaded_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</dd>
                <dt>Số tiền OCR</dt><dd>{{ $receipt->ocr_amount === null ? 'Chưa đọc được' : number_format($receipt->ocr_amount, 0, ',', '.').'₫' }}</dd>
                <dt>Tham chiếu OCR</dt><dd>{{ $receipt->ocr_reference ?? 'Chưa đọc được' }}</dd>
                @if($receipt->ocr_observed_at)<dt>Giờ trên ảnh</dt><dd>{{ $receipt->ocr_observed_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</dd>@endif
                @if($receipt->ocr_recipient_matches !== null)<dt>Tài khoản nhận trên ảnh</dt><dd>{{ $receipt->ocr_recipient_matches ? 'Khớp tài khoản của đơn' : 'Khác tài khoản của đơn' }}</dd>@endif
                @if($receipt->ocr_bank_matches !== null)<dt>Tên ngân hàng nhận trên ảnh</dt><dd>{{ $receipt->ocr_bank_matches ? 'Khớp tên đã lưu' : 'Khác tên đã lưu' }}</dd>@endif
                <dt>Đối chiếu ảnh</dt><dd>{{ \App\Models\OrderPaymentReceipt::LABELS[$receipt->result] }}@if($receipt->rejected_at) · Đã từ chối @endif</dd>
            </dl>
            <p class="page-subtitle">Kiểm tra tiền đã vào tài khoản bằng sao kê ngân hàng trước khi xác nhận.</p>
        @endif
        @if($canVerify)
            <form method="POST" action="{{ route('admin.payments.verify', $order) }}" data-confirm="Tôi đã đối chiếu số tiền thực nhận của đơn này." data-confirm-title="Xác nhận thanh toán" data-confirm-text="Xác nhận đã nhận tiền" data-confirm-type="primary">
                @csrf
                <div class="form-group"><label for="received-amount">Số tiền thực nhận (₫)</label><input id="received-amount" class="form-control" type="number" name="amount" min="0" step="1" required value="{{ old('amount') }}"></div>
                @if($bank)
                    <div class="form-group"><label for="received-reference">Nội dung trên sao kê</label><input id="received-reference" class="form-control" name="reference" maxlength="40" required value="{{ old('reference') }}"></div>
                    <div class="form-group"><label for="received-transaction">Mã giao dịch ngân hàng</label><input id="received-transaction" class="form-control" name="transaction" maxlength="100" required value="{{ old('transaction') }}"></div>
                @endif
                <label class="check-row"><input type="checkbox" name="verified" value="1" required> Tôi đã xác minh cửa hàng nhận đủ tiền</label>
                <div class="form-actions"><button type="submit" class="btn btn-primary">Xác nhận đã nhận tiền</button></div>
            </form>
        @endif
        @if($receipt && !$receipt->rejected_at && $canVerify)
            <form method="POST" action="{{ route('admin.payments.receipts.reject', [$order, $receipt]) }}" class="form-actions" data-submit-lock="Đang xử lý…">
                @csrf
                <button type="submit" class="btn btn-secondary">Từ chối xác nhận</button>
            </form>
        @endif
        @foreach(['payment', 'amount', 'reference', 'transaction', 'verified', 'receipt'] as $field)
            @error($field)<p class="field-error" role="alert">{{ $message }}</p>@enderror
        @endforeach
    </section>
@else
    <section class="order-payment" aria-label="Thanh toán">
        <h3>{{ $order->payment_method_label }}</h3>
        <p>{{ $order->payment_status_label }}</p>
    </section>
@endif
