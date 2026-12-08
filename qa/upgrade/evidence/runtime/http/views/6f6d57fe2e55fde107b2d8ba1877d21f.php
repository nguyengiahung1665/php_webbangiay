<?php if($order->relationLoaded('payment') && $order->payment): ?>
    <?php ($payment = $order->payment); ?>
    <section class="panel order-payment" aria-label="Thanh toán">
        <h2><?php echo e($order->payment_method_label); ?></h2>
        <p><span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['badge', 'badge-green' => $payment->status === 'paid', 'badge-yellow' => $payment->status !== 'paid']); ?>"><?php echo e($payment->label); ?></span></p>
        <dl><dt>Số tiền</dt><dd><?php echo e(number_format($payment->expected_amount)); ?>₫</dd></dl>
        <?php if($payment->awaitingTransfer() && !$payment->pastDeadline()): ?>
            <dl class="transfer-details">
                <dt>Ngân hàng</dt><dd><?php echo e($payment->bank_snapshot['bank_name']); ?></dd>
                <dt>Chủ tài khoản</dt><dd><?php echo e($payment->bank_snapshot['account_name']); ?></dd>
                <dt>Số tài khoản</dt><dd><?php echo e($payment->bank_snapshot['account_number']); ?></dd>
                <dt>Nội dung chuyển khoản</dt><dd><code><?php echo e($payment->reference); ?></code></dd>
                <dt>Hạn giữ hàng</dt><dd><?php echo e($payment->expires_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i')); ?></dd>
            </dl>
            <?php if($qr = app(\App\Services\PaymentQr::class)->image($payment)): ?>
                <figure class="transfer-qr">
                    <img src="<?php echo e($qr); ?>" width="228" height="228" alt="Mã VietQR cho đơn <?php echo e($order->order_code); ?>">
                    <figcaption>Quét bằng ứng dụng ngân hàng rồi kiểm tra số tài khoản, số tiền và nội dung trước khi chuyển.</figcaption>
                </figure>
            <?php endif; ?>
            <p class="page-subtitle">Chuyển đúng số tiền và nội dung. Cửa hàng xác minh thanh toán trên sao kê.</p>
            <?php if($payment->status === 'awaiting_transfer'): ?>
                <form class="form-actions" method="POST" action="<?php echo e(route('orders.transfer.report', $order)); ?>"><?php echo csrf_field(); ?><button class="btn btn-primary" type="submit">Tôi đã chuyển khoản</button></form>
            <?php endif; ?>
        <?php elseif($payment->pastDeadline() && $payment->status !== 'paid'): ?>
            <p>Đã qua hạn giữ hàng. Nếu bạn đã chuyển tiền, hãy <a class="text-link" href="<?php echo e(route('support.index')); ?>">liên hệ cửa hàng</a> để đối soát.</p>
        <?php endif; ?>
        <?php $__errorArgs = ['payment'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error" role="alert"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </section>
<?php endif; ?>
<?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/orders/payment.blade.php ENDPATH**/ ?>