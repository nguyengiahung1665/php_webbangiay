<?php $__env->startSection('title', 'Khách hàng thân thiết'); ?>
<?php $__env->startSection('content'); ?>
<div class="container page-shell">
    <h1 class="page-title">Khách hàng thân thiết</h1>
    <section class="panel">
        <h2><?php echo e($tier?->name ?? 'Thành viên'); ?></h2>
        <p><?php echo e($stats->orders); ?> đơn hoàn thành · <?php echo e(number_format($stats->spend)); ?>₫ tiền sản phẩm sau ưu đãi</p>
        <?php if($tier?->discount_value): ?>
            <p>Ưu đãi <?php echo e(number_format($tier->discount_value)); ?><?php echo e($tier->discount_type === 'percent' ? '%' : '₫'); ?> <?php if($tier->max_discount): ?>· tối đa <?php echo e(number_format($tier->max_discount)); ?>₫<?php endif; ?></p>
        <?php else: ?>
            <p>Chưa có ưu đãi theo hạng.</p>
        <?php endif; ?>
        <?php if($next): ?>
            <p>Đến cấp <?php echo e($next->name); ?> cần thêm <?php echo e(max(0, $next->min_orders - $stats->orders)); ?> đơn và <?php echo e(number_format(max(0, $next->min_spend - $stats->spend))); ?>₫.</p>
        <?php endif; ?>
        <p>Điều kiện tích lũy là đơn được cửa hàng và khách xác nhận. Số tiền tích lũy tính theo hàng hóa đã thanh toán, trừ phí giao.</p>
    </section>
    <h2 id="lich-su-uu-dai">Lịch sử ưu đãi theo hạng</h2>
    <?php $__empty_1 = true; $__currentLoopData = $benefits; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <p><a href="<?php echo e(route('orders.show', $order)); ?>"><?php echo e($order->order_code); ?></a> · <?php echo e($order->pricing_snapshot['name']); ?> · giảm <?php echo e(number_format($order->discount_total)); ?>₫</p>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <p>Chưa sử dụng ưu đãi theo hạng.</p>
    <?php endif; ?>
    <?php echo e($benefits->links('partials.pagination')); ?>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/profile/loyalty.blade.php ENDPATH**/ ?>