<div class="admin-notifications" id="admin-notifications">
    <button type="button" class="notification-bell" id="notification-bell" aria-label="Thông báo đơn hàng" aria-expanded="false" aria-controls="notification-panel">
        <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'package','size' => '18']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'package','size' => '18']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
        <span class="notification-count" id="notification-count" hidden>0</span>
    </button>
    <div class="notification-panel" id="notification-panel" hidden>
        <div class="notification-panel__header">
            <strong>Thông báo</strong>
            <button type="button" id="notifications-mark-read">Đánh dấu tất cả đã đọc</button>
        </div>
        <div id="notification-list" class="notification-list"></div>
        <p id="notification-empty" class="notification-empty">Chưa có thông báo mới.</p>
    </div>
</div>
<?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/components/admin-notifications.blade.php ENDPATH**/ ?>