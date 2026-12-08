<?php $__env->startSection('title', 'Đặt lại mật khẩu'); ?>
<?php $__env->startSection('content'); ?>
<div class="auth-shell">
    <section class="auth-visual"><p class="eyebrow">Bảo mật tài khoản</p><h2>MỘT KHỞI ĐẦU AN TOÀN HƠN.</h2><p>Chọn mật khẩu mới có ít nhất 6 ký tự và không chia sẻ với người khác.</p></section>
    <div class="auth-main"><div class="auth-card"><p class="eyebrow">Mật khẩu mới</p><h1>Đặt lại mật khẩu</h1><p class="auth-card__lead">Hoàn tất thông tin để truy cập lại tài khoản.</p>
        <form method="POST" action="<?php echo e(route('password.update')); ?>" data-validate novalidate><?php echo csrf_field(); ?><input type="hidden" name="token" value="<?php echo e($token); ?>">
            <div class="form-group"><label for="email">Email</label><input type="email" name="email" id="email" class="form-control <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('email', $email)); ?>" required data-required-message="Vui lòng nhập email."><?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="field-error"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><span class="field-error" data-error-for="email" hidden></span></div>
            <div class="form-group"><label for="password">Mật khẩu mới</label><input type="password" name="password" id="password" class="form-control <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" minlength="6" required data-required-message="Vui lòng nhập mật khẩu mới."><?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="field-error"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><span class="field-error" data-error-for="password" hidden></span></div>
            <div class="form-group"><label for="password_confirmation">Xác nhận mật khẩu</label><input type="password" name="password_confirmation" id="password_confirmation" class="form-control" minlength="6" required data-required-message="Vui lòng xác nhận mật khẩu."><span class="field-error" data-error-for="password_confirmation" hidden></span></div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Đặt lại mật khẩu <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'check']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check']); ?>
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
    </div></div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/auth/reset-password.blade.php ENDPATH**/ ?>