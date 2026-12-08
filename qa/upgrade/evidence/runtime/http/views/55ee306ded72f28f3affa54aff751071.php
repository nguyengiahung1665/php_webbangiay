<?php if($order->relationLoaded('payment') && $order->payment): ?>
    <?php
        $payment = $order->payment;
        $bank = $order->payment_method === \App\Models\Order::BANK_TRANSFER;
        $canVerify = $bank ? $order->status === 'pending' && $payment->awaitingTransfer() && !$payment->pastDeadline()
            : $payment->status === 'pending' && in_array($order->status, ['shipping', 'delivered', 'completed'], true);
    ?>
    <section class="order-payment" aria-label="Đối soát thanh toán">
        <h3>Đối soát thanh toán</h3>
        <p><?php echo e($order->payment_method_label); ?> · <strong><?php echo e($payment->label); ?></strong></p>
        <dl>
            <dt>Số tiền cần nhận</dt><dd><?php echo e(number_format($payment->expected_amount)); ?>₫</dd>
            <?php if($bank): ?><dt>Mã tham chiếu</dt><dd><?php echo e($payment->reference); ?></dd><?php endif; ?>
            <?php if($payment->verified_at): ?><dt>Đã xác nhận</dt><dd><?php echo e($payment->verified_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i')); ?> · <?php echo e($payment->verifier?->name ?? '—'); ?></dd><?php endif; ?>
        </dl>
        <?php if($canVerify): ?>
            <form method="POST" action="<?php echo e(route('admin.payments.verify', $order)); ?>" data-confirm="Tôi đã đối chiếu số tiền thực nhận của đơn này." data-confirm-title="Xác nhận thanh toán" data-confirm-text="Xác nhận đã nhận tiền" data-confirm-type="primary">
                <?php echo csrf_field(); ?>
                <div class="form-group"><label for="received-amount">Số tiền thực nhận (₫)</label><input id="received-amount" class="form-control" type="number" name="amount" min="0" step="1" required value="<?php echo e(old('amount')); ?>"></div>
                <?php if($bank): ?>
                    <div class="form-group"><label for="received-reference">Nội dung trên sao kê</label><input id="received-reference" class="form-control" name="reference" maxlength="40" required value="<?php echo e(old('reference')); ?>"></div>
                    <div class="form-group"><label for="received-transaction">Mã giao dịch ngân hàng</label><input id="received-transaction" class="form-control" name="transaction" maxlength="100" required value="<?php echo e(old('transaction')); ?>"></div>
                <?php endif; ?>
                <label class="check-row"><input type="checkbox" name="verified" value="1" required> Tôi đã xác minh cửa hàng nhận đủ tiền</label>
                <div class="form-actions"><button type="submit" class="btn btn-primary">Xác nhận đã nhận tiền</button></div>
            </form>
        <?php endif; ?>
        <?php $__currentLoopData = ['payment', 'amount', 'reference', 'transaction', 'verified']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php $__errorArgs = [$field];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error" role="alert"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </section>
<?php endif; ?>
<?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/orders/payment.blade.php ENDPATH**/ ?>