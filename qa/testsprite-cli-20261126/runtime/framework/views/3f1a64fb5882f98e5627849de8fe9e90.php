<div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="false">
    <?php $__currentLoopData = ['success', 'error', 'warning', 'info']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php if(session($type)): ?>
            <div class="app-toast app-toast--<?php echo e($type); ?>" data-auto-dismiss="7000" role="status">
                <span class="app-toast__icon" aria-hidden="true"></span>
                <div class="app-toast__message"><?php echo e(session($type)); ?></div>
                <button type="button" class="app-toast__close" aria-label="Đóng thông báo">&times;</button>
            </div>
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/components/toast-container.blade.php ENDPATH**/ ?>