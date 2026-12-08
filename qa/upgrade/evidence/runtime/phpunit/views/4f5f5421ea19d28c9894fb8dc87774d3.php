<?php $__env->startSection('title', 'Tài khoản của tôi'); ?>

<?php $__env->startSection('content'); ?>
<?php $passwordTab = $errors->hasAny(['current_password', 'new_password', 'new_password_confirmation']); ?>
<div class="container page-shell">
    <ul class="breadcrumb"><li><a href="<?php echo e(route('home')); ?>">Trang chủ</a></li><li>Tài khoản</li></ul>
    <nav class="membership-links" aria-label="Tài khoản">
        <a href="<?php echo e(route('profile.index')); ?>" aria-current="page">Thông tin cá nhân</a>
        <a href="<?php echo e(route('orders.index')); ?>">Đơn hàng của tôi</a>
        <a href="<?php echo e(route('orders.index', ['tab'=>'shipping'])); ?>">Đang giao</a>
        <a href="<?php echo e(route('orders.index', ['tab'=>'delivered'])); ?>">Đã giao</a>
        <a href="<?php echo e(route('orders.index', ['tab'=>'cancelled'])); ?>">Đã hủy</a>
        <a href="<?php echo e(route('wishlist.index')); ?>">Yêu thích</a>
        <a href="<?php echo e(route('loyalty.index')); ?>">Khách hàng thân thiết</a>
        <a href="<?php echo e(route('loyalty.index')); ?>#lich-su-uu-dai">Lịch sử ưu đãi</a>
        <a href="<?php echo e(route('support.index')); ?>">Hỗ trợ</a>
    </nav>
    <header class="<?php echo \Illuminate\Support\Arr::toCssClasses(['membership-banner', 'membership-banner--vip' => $tier?->is_vip]); ?>">
        <p>SneakerShop Membership</p>
        <h1><?php echo e($tier?->name ?? 'Thành viên'); ?></h1>
        <?php if($tier?->is_vip): ?><span class="membership-vip">VIP</span><?php endif; ?>
        <p>Mỗi bước đi, một dấu ấn.</p>
    </header>
    <section class="membership-identity" aria-label="Thông tin hội viên">
        <?php if (isset($component)) { $__componentOriginal7f090441a9fbcbdb79f93aa758813530 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7f090441a9fbcbdb79f93aa758813530 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.account-avatar','data' => ['user' => $user,'large' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('account-avatar'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['user' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($user),'large' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7f090441a9fbcbdb79f93aa758813530)): ?>
<?php $attributes = $__attributesOriginal7f090441a9fbcbdb79f93aa758813530; ?>
<?php unset($__attributesOriginal7f090441a9fbcbdb79f93aa758813530); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7f090441a9fbcbdb79f93aa758813530)): ?>
<?php $component = $__componentOriginal7f090441a9fbcbdb79f93aa758813530; ?>
<?php unset($__componentOriginal7f090441a9fbcbdb79f93aa758813530); ?>
<?php endif; ?>
        <div><h2><?php echo e($user->name); ?></h2><p><?php echo e($user->email); ?> <?php if($user->phone): ?> · <?php echo e($user->phone); ?> <?php endif; ?></p><p>Tham gia <?php echo e($user->created_at?->format('d/m/Y')); ?></p></div>
        <a class="btn btn-primary" href="#chinh-sua-ho-so">Chỉnh sửa hồ sơ</a>
    </section>
    <dl class="membership-stats">
        <div><dt>Đơn hoàn thành</dt><dd><?php echo e($completed); ?></dd></div>
        <div><dt>Chi tiêu đủ điều kiện</dt><dd><?php echo e(number_format($stats->spend)); ?>₫</dd></div>
        <div><dt>Sản phẩm yêu thích</dt><dd><?php echo e($wishCount); ?></dd></div>
        <div><dt>Đơn đang xử lý</dt><dd><?php echo e($processing); ?></dd></div>
    </dl>
    <section class="membership-benefits" aria-label="Quyền lợi và tiến độ">
        <?php if($tier && $tier->discount_value): ?>
            <span class="badge badge-green">Ưu đãi <?php echo e($tier->discount_type === 'percent' ? $tier->discount_value.'%' : number_format($tier->discount_value).'₫'); ?></span>
        <?php endif; ?>
        <?php if($next): ?>
            <span>Cấp tiếp theo <strong><?php echo e($next->name); ?></strong> · <?php echo e(min($stats->orders, $next->min_orders)); ?>/<?php echo e($next->min_orders); ?> đơn · <?php echo e(number_format(min($stats->spend, $next->min_spend))); ?>/<?php echo e(number_format($next->min_spend)); ?>₫</span>
        <?php endif; ?>
        <a href="<?php echo e(route('loyalty.index')); ?>">Xem quyền lợi</a>
    </section>

    <div class="profile-shell" id="chinh-sua-ho-so" data-profile-tabs>
        <nav class="profile-menu" aria-label="Cài đặt tài khoản">
            <button type="button" class="profile-tab <?php echo e($passwordTab ? '' : 'is-active'); ?>" data-profile-tab="personal">Cập nhật thông tin cá nhân</button>
            <button type="button" class="profile-tab <?php echo e($passwordTab ? 'is-active' : ''); ?>" data-profile-tab="password">Đổi mật khẩu</button>
            <a href="<?php echo e(route('orders.index')); ?>">Đơn hàng của tôi</a>
            <a href="<?php echo e(route('wishlist.index')); ?>">Sản phẩm yêu thích</a>
        </nav>

        <div class="profile-panel">
            <section class="profile-section" data-profile-section="personal" <?php echo e($passwordTab ? 'hidden' : ''); ?>>
                <h2>Ảnh đại diện</h2>
                <div class="membership-avatar-editor">
                    <form method="POST" action="<?php echo e(route('profile.avatar.store')); ?>" enctype="multipart/form-data" data-image-preview data-submit-lock="Đang tải ảnh…">
                        <?php echo csrf_field(); ?>
                        <label for="avatar">Ảnh JPEG, PNG hoặc WebP, tối đa 3 MB</label>
                        <input class="form-control" id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                        <img class="upload-preview" alt="Xem trước ảnh đại diện" hidden>
                        <?php $__errorArgs = ['avatar'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error" role="alert"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        <button type="submit" class="btn btn-primary">Lưu ảnh đại diện</button>
                    </form>
                    <?php if($user->avatar_path): ?>
                        <form method="POST" action="<?php echo e(route('profile.avatar.destroy')); ?>"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-secondary" type="submit">Về ảnh mặc định</button></form>
                    <?php endif; ?>
                </div>
                <h2>Thông tin cá nhân</h2>
                <form method="POST" action="<?php echo e(route('profile.update')); ?>" data-validate novalidate><?php echo csrf_field(); ?>
                    <div class="form-grid">
                        <div class="form-group span-2"><label for="name">Họ và tên *</label><input id="name" type="text" name="name" class="form-control <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('name', $user->name)); ?>" required data-required-message="Họ và tên là bắt buộc."><?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="field-error"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><span class="field-error" data-error-for="name" hidden></span></div>
                        <div class="form-group"><label for="email">Email</label><input id="email" type="email" class="form-control" value="<?php echo e($user->email); ?>" disabled></div>
                        <div class="form-group"><label for="phone">Số điện thoại *</label><input id="phone" type="tel" name="phone" class="form-control <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('phone', $user->phone)); ?>" required data-required-message="Vui lòng nhập số điện thoại."><?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="field-error"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><span class="field-error" data-error-for="phone" hidden></span></div>
                        <div class="form-group span-2"><label>Giới tính *</label><div class="form-actions"><?php $__currentLoopData = ['male' => 'Nam', 'female' => 'Nữ', 'other' => 'Không xác định']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><label class="check-row"><input type="radio" name="gender" value="<?php echo e($value); ?>" <?php if(old('gender', $user->gender ?? 'other') === $value): echo 'checked'; endif; ?>> <?php echo e($label); ?></label><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php $__errorArgs = ['gender'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="field-error"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                        <div class="form-group"><label for="province_code">Tỉnh / Thành phố *</label><select id="province_code" name="province_code" class="form-control <?php $__errorArgs = ['province_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required data-selected="<?php echo e(old('province_code', $user->province_code)); ?>" data-required-message="Vui lòng chọn tỉnh/thành phố."><option value="">Chọn tỉnh/thành phố</option></select><?php $__errorArgs = ['province_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="field-error"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><span class="field-error" data-error-for="province_code" hidden></span></div>
                        <div class="form-group"><label for="ward_code">Phường / Xã *</label><select id="ward_code" name="ward_code" class="form-control <?php $__errorArgs = ['ward_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required data-selected="<?php echo e(old('ward_code', $user->ward_code)); ?>" data-required-message="Vui lòng chọn phường/xã." disabled><option value="">Chọn phường/xã</option></select><?php $__errorArgs = ['ward_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="field-error"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><span class="field-error" data-error-for="ward_code" hidden></span></div>
                        <div class="form-group span-2"><label for="address_detail">Địa chỉ chi tiết *</label><input id="address_detail" type="text" name="address_detail" class="form-control <?php $__errorArgs = ['address_detail'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('address_detail', $user->address_detail)); ?>" placeholder="Số nhà, tên đường..." required data-required-message="Vui lòng nhập địa chỉ chi tiết."><?php $__errorArgs = ['address_detail'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="field-error"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><span class="field-error" data-error-for="address_detail" hidden></span></div>
                    </div>
                    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                </form>
            </section>

            <section class="profile-section" data-profile-section="password" <?php echo e($passwordTab ? '' : 'hidden'); ?>>
                <h2>Đổi mật khẩu</h2>
                <form method="POST" action="<?php echo e(route('profile.password')); ?>" data-validate novalidate><?php echo csrf_field(); ?>
                    <?php $__currentLoopData = [['current_password','Mật khẩu hiện tại','Vui lòng nhập mật khẩu hiện tại.'],['new_password','Mật khẩu mới','Vui lòng nhập mật khẩu mới.'],['new_password_confirmation','Xác nhận mật khẩu mới','Vui lòng xác nhận mật khẩu mới.']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$field,$label,$requiredMessage]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="form-group"><label for="<?php echo e($field); ?>"><?php echo e($label); ?> *</label><input id="<?php echo e($field); ?>" type="password" name="<?php echo e($field); ?>" class="form-control <?php $__errorArgs = [$field];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required <?php echo e($field === 'new_password' ? 'minlength=6' : ''); ?> data-required-message="<?php echo e($requiredMessage); ?>"><?php $__errorArgs = [$field];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="field-error"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><span class="field-error" data-error-for="<?php echo e($field); ?>" hidden></span></div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <button type="submit" class="btn btn-primary">Đổi mật khẩu</button>
                </form>
            </section>
        </div>
    </div>
</div>
<script id="vietnam-addresses-data" type="application/json"><?php echo json_encode($locations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
document.querySelectorAll('[data-profile-tab]').forEach(button => button.addEventListener('click', () => {
    document.querySelectorAll('[data-profile-tab]').forEach(tab => tab.classList.toggle('is-active', tab === button));
    document.querySelectorAll('[data-profile-section]').forEach(section => section.hidden = section.dataset.profileSection !== button.dataset.profileTab);
}));
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/profile/index.blade.php ENDPATH**/ ?>