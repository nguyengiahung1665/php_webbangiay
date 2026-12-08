<dialog class="order-cancel" id="order-cancel" aria-labelledby="order-cancel-title" data-has-errors="{{ $errors->hasAny(['reason', 'details']) ? 1 : 0 }}">
    <form method="POST" action="{{ route('orders.cancel', $order->id) }}">
        @csrf
        <div class="dialog-heading"><h2 id="order-cancel-title">Hủy đơn hàng</h2><button type="button" class="icon-button" data-close aria-label="Đóng hộp thoại"><x-icon name="close" /></button></div>
        <label for="cancel-reason">Lý do hủy</label>
        <select name="reason" id="cancel-reason" class="form-control" autofocus required>
            <option value="">Chọn lý do</option>
            @foreach(\App\Services\OrderStatusService::CANCELLATION_REASONS as $value => $label)
                <option value="{{ $value }}" @selected(old('reason') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('reason')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        <div>
            <label for="cancel-details">Nội dung bổ sung *</label>
            <textarea name="details" id="cancel-details" class="form-control" maxlength="500">{{ old('details') }}</textarea>
            @error('details')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="order-actions">
            <button type="button" class="btn btn-secondary" data-close>Quay lại</button>
            <button class="btn btn-danger">Xác nhận hủy</button>
        </div>
    </form>
</dialog>
