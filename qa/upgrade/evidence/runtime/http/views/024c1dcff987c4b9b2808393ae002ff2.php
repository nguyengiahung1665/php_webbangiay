<?php $__env->startSection('title', 'Quyền riêng tư'); ?>
<?php $__env->startSection('content'); ?>
<div class="container page-shell">
    <h1 class="page-title">Quyền riêng tư</h1>
    <p>Cửa hàng thống kê lượt xem catalog bằng mã trình duyệt ngẫu nhiên, phiên, đường dẫn sản phẩm và nhóm thiết bị. Số khách duy nhất là ước tính theo trình duyệt. Lượt xem thống kê được lưu 90 ngày.</p>
    <form method="POST" action="<?php echo e(route('privacy.preference')); ?>"><?php echo csrf_field(); ?>
        <input type="hidden" name="opt_out" value="<?php echo e(request()->cookie('visit_opt_out') === '1' ? 0 : 1); ?>">
        <button class="btn btn-secondary"><?php echo e(request()->cookie('visit_opt_out') === '1' ? 'Bật thống kê cho trình duyệt này' : 'Tắt thống kê cho trình duyệt này'); ?></button>
    </form>
    <p><a href="<?php echo e(route('support.index')); ?>">Cách cửa hàng lưu lịch sử hỗ trợ</a></p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/support/privacy.blade.php ENDPATH**/ ?>