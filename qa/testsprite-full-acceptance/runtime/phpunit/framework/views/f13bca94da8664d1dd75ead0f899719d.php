<?php $__env->startSection('title', 'Thanh toán'); ?>

<?php $__env->startSection('content'); ?>
<div class="container page-shell">
    <ul class="breadcrumb"><li><a href="<?php echo e(route('home')); ?>">Trang chủ</a></li><li><a href="<?php echo e(route('cart.index')); ?>">Giỏ hàng</a></li><li>Thanh toán</li></ul>
    <header class="page-header"><div><p class="eyebrow">Bước cuối cùng</p><h1 class="page-title">THANH TOÁN</h1><p class="page-subtitle">Kiểm tra thông tin trước khi xác nhận đơn hàng.</p></div></header>

    <div class="checkout-layout">
        <form method="POST" action="<?php echo e(route('checkout.place')); ?>" id="checkout-form" class="checkout-card" data-validate data-submit-lock="Đang đặt hàng…" novalidate>
            <?php echo csrf_field(); ?>
            <input type="hidden" name="checkout_key" value="<?php echo e(old('checkout_key', $checkoutKey)); ?>">
            <h2>Thông tin giao hàng</h2>
            <div class="checkout-fields-grid">
                <div class="form-group span-2"><label for="full_name">Họ và tên *</label><input type="text" name="full_name" id="full_name" class="form-control <?php $__errorArgs = ['full_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('full_name', auth()->user()->name)); ?>" maxlength="255" required data-required-message="Vui lòng nhập họ tên người nhận." aria-invalid="<?php echo e($errors->has('full_name') ? 'true' : 'false'); ?>"><span class="field-error" data-error-for="full_name" <?php if(!$errors->has('full_name')): ?> hidden <?php endif; ?>><?php echo e($errors->first('full_name')); ?></span></div>
                <div class="form-group"><label for="email">Email *</label><input type="email" name="email" id="email" class="form-control <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('email', auth()->user()->email)); ?>" maxlength="255" required data-required-message="Vui lòng nhập email." data-email-message="Email không hợp lệ." aria-invalid="<?php echo e($errors->has('email') ? 'true' : 'false'); ?>"><span class="field-error" data-error-for="email" <?php if(!$errors->has('email')): ?> hidden <?php endif; ?>><?php echo e($errors->first('email')); ?></span></div>
                <div class="form-group"><label for="phone">Số điện thoại *</label><input type="tel" name="phone" id="phone" class="form-control <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('phone', auth()->user()->phone)); ?>" maxlength="20" required data-required-message="Vui lòng nhập số điện thoại." aria-invalid="<?php echo e($errors->has('phone') ? 'true' : 'false'); ?>"><span class="field-error" data-error-for="phone" <?php if(!$errors->has('phone')): ?> hidden <?php endif; ?>><?php echo e($errors->first('phone')); ?></span></div>
                <div class="form-group"><label for="province_code">Tỉnh / Thành phố *</label><select id="province_code" name="province_code" class="form-control <?php $__errorArgs = ['province_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required data-selected="<?php echo e(old('province_code', auth()->user()->province_code)); ?>" data-required-message="Vui lòng chọn tỉnh/thành phố." aria-invalid="<?php echo e($errors->has('province_code') ? 'true' : 'false'); ?>"><option value="">Chọn tỉnh/thành phố</option></select><span class="field-error" data-error-for="province_code" <?php if(!$errors->has('province_code')): ?> hidden <?php endif; ?>><?php echo e($errors->first('province_code')); ?></span></div>
                <div class="form-group"><label for="ward_code">Phường / Xã *</label><select id="ward_code" name="ward_code" class="form-control <?php $__errorArgs = ['ward_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required data-selected="<?php echo e(old('ward_code', auth()->user()->ward_code)); ?>" data-required-message="Vui lòng chọn phường/xã." aria-invalid="<?php echo e($errors->has('ward_code') ? 'true' : 'false'); ?>" disabled><option value="">Chọn phường/xã</option></select><span class="field-error" data-error-for="ward_code" <?php if(!$errors->has('ward_code')): ?> hidden <?php endif; ?>><?php echo e($errors->first('ward_code')); ?></span></div>
                <div class="form-group span-2"><label for="address_detail">Địa chỉ chi tiết *</label><input type="text" name="address_detail" id="address_detail" class="form-control <?php $__errorArgs = ['address_detail'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('address_detail', auth()->user()->address_detail)); ?>" maxlength="255" placeholder="Số nhà, tên đường..." required data-required-message="Vui lòng nhập địa chỉ chi tiết." aria-invalid="<?php echo e($errors->has('address_detail') ? 'true' : 'false'); ?>"><span class="field-error" data-error-for="address_detail" <?php if(!$errors->has('address_detail')): ?> hidden <?php endif; ?>><?php echo e($errors->first('address_detail')); ?></span></div>
                <div class="form-group span-2"><label for="note">Ghi chú</label><textarea name="note" id="note" class="form-control <?php $__errorArgs = ['note'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" maxlength="1000" placeholder="Ghi chú cho đơn hàng (không bắt buộc)"><?php echo e(old('note')); ?></textarea><span class="field-error" data-error-for="note" <?php if(!$errors->has('note')): ?> hidden <?php endif; ?>><?php echo e($errors->first('note')); ?></span></div>
            </div>

            <h2 style="margin-top:28px">Phương thức thanh toán</h2>
            <fieldset class="payment-options">
                <legend class="sr-only">Phương thức thanh toán</legend>
                <label class="payment-option"><input type="radio" name="payment_method" value="cod" <?php if(!$bankAvailable || old('payment_method', 'cod') !== 'bank_transfer'): echo 'checked'; endif; ?>><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'package']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'package']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><span><strong>Thanh toán khi nhận hàng (COD)</strong><small>Thanh toán trực tiếp cho nhân viên giao hàng.</small></span></label>
                <label class="payment-option"><input type="radio" name="payment_method" value="bank_transfer" <?php if(!$bankAvailable): echo 'disabled'; endif; ?> <?php if($bankAvailable && old('payment_method') === 'bank_transfer'): echo 'checked'; endif; ?>><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'bank']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'bank']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><span><strong>Chuyển khoản ngân hàng</strong><small><?php echo e($bankAvailable ? 'Xem số tiền và thông tin nhận sau khi đặt hàng.' : 'Tạm thời chưa khả dụng.'); ?></small></span></label>
                <?php $__errorArgs = ['payment_method'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error" role="alert"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </fieldset>

            <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:24px">Đặt hàng · <?php echo e(number_format($total)); ?>₫ <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'arrow-right']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'arrow-right']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></button>
        </form>

        <aside class="summary-card checkout-summary">
            <div class="checkout-coupon">
            <form action="<?php echo e(route('checkout.coupon')); ?>" method="POST">
                <?php echo csrf_field(); ?>
                <label for="coupon">Mã giảm giá</label>
                <div class="order-actions"><input id="coupon" name="coupon" class="form-control" value="<?php echo e(old('coupon', $coupon)); ?>" maxlength="40" placeholder="Nhập mã"><button class="btn btn-secondary btn-sm">Áp dụng</button></div>
            </form>
            <?php if($coupon): ?><form method="POST" action="<?php echo e(route('checkout.coupon')); ?>"><?php echo csrf_field(); ?><button class="btn btn-secondary btn-sm">Xóa mã <?php echo e($coupon); ?></button></form><?php endif; ?>
            <?php if($couponError || $errors->has('coupon')): ?><p class="field-error" role="alert"><?php echo e($couponError ?? $errors->first('coupon')); ?></p><?php endif; ?>
            </div>
            <h2>Đơn hàng của bạn</h2>
            <div class="order-mini-list">
                <?php $__currentLoopData = $cartItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="order-mini-item"><img src="<?php echo e($item->product->thumbnail_url); ?>" alt="<?php echo e($item->product->name); ?>" data-product-image data-fallback-src="<?php echo e(asset('images/product-placeholder.svg')); ?>"><div><strong><?php echo e($item->product->name); ?></strong><small><?php if($item->variant?->size): ?>Size <?php echo e($item->variant->size); ?><?php endif; ?> <?php if($item->variant?->color_name): ?> · <?php echo e($item->variant->color_name); ?><?php endif; ?> · SL <?php echo e($item->quantity); ?></small></div><strong><?php echo e(number_format($item->subtotal)); ?>₫</strong></div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <div class="summary-line"><span>Tạm tính</span><strong><?php echo e(number_format($subtotal)); ?>₫</strong></div>
            <div class="summary-line"><span>Phí vận chuyển</span><strong><?php echo e($shippingFee ? number_format($shippingFee).'₫' : 'Miễn phí'); ?></strong></div>
            <?php if($quote['discount']): ?><div class="summary-line"><span><?php echo e($quote['snapshot']['name']); ?></span><strong>−<?php echo e(number_format($quote['discount'])); ?>₫</strong></div><?php endif; ?>
            <p class="page-subtitle">Áp dụng một ưu đãi trên giá SKU hiện tại. Phí giao tính theo tạm tính trước ưu đãi.</p>
            <div class="summary-total"><span>Tổng cộng</span><strong><?php echo e(number_format($total)); ?>₫</strong></div>
            <p class="page-subtitle"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'shield','size' => '15']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'shield','size' => '15']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?> Thông tin của bạn được bảo mật.</p>
        </aside>
    </div>
</div>
<script id="vietnam-addresses-data" type="application/json"><?php echo json_encode($locations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
(() => {
    const form = document.getElementById('checkout-form'); if (!form) return;
    const key = <?php echo json_encode('checkout-form-'.hash_hmac('sha256', session()->getId(), config('app.key'))) ?>; const fields = ['full_name','email','phone','province_code','ward_code','address_detail','note'];
    try { const saved = JSON.parse(sessionStorage.getItem(key) || '{}'); fields.forEach(name => { const field=form.elements[name]; if(field && saved[name] !== undefined && !field.value){ field.value=saved[name]; if(name.includes('_code')) field.dataset.selected=saved[name]; } }); } catch {}
    const save = () => { const data={}; fields.forEach(name => { if(form.elements[name]) data[name]=form.elements[name].value; }); try { sessionStorage.setItem(key, JSON.stringify(data)); } catch {} };
    form.addEventListener('input', save); form.addEventListener('change', save); form.addEventListener('submit', event => queueMicrotask(() => { if(!event.defaultPrevented) sessionStorage.removeItem(key); }));
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/checkout/index.blade.php ENDPATH**/ ?>