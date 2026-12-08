<?php $__env->startSection('title', 'Đơn hàng '.$order->order_code); ?>

<?php $__env->startSection('content'); ?>
<?php
    $statusOrder = \App\Models\Order::FLOW;
    $currentIndex = array_search($order->status, $statusOrder, true);
    $statusLabels = \App\Models\Order::LABELS;
?>
<div class="container page-shell">
    <ul class="breadcrumb"><li><a href="<?php echo e(route('home')); ?>">Trang chủ</a></li><li><a href="<?php echo e(route('orders.index')); ?>">Đơn hàng</a></li><li><?php echo e($order->order_code); ?></li></ul>
    <header class="page-header"><div><p class="eyebrow">Đặt ngày <?php echo e($order->created_at->format('d/m/Y')); ?></p><h1 class="page-title">#<?php echo e($order->order_code); ?></h1><p class="page-subtitle">Cập nhật gần nhất <?php echo e($order->updated_at->format('d/m/Y H:i')); ?></p></div><span id="order-status-badge" class="status-badge status-<?php echo e($order->status); ?>"><?php echo e($order->status_label); ?></span></header>

    <div class="panel" style="margin-bottom:24px">
        <p id="order-status-refresh" hidden><a href="<?php echo e(route('orders.show', $order)); ?>">Tải lại chi tiết đơn hàng</a></p>
        <?php if($order->status === 'cancelled'): ?>
            <div class="status-badge status-cancelled">Đơn hàng đã hủy</div>
        <?php else: ?>
            <ol class="status-flow" aria-label="Tiến trình đơn hàng"><?php $__currentLoopData = $statusOrder; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li <?php if($status === $order->status): ?> aria-current="step" <?php endif; ?> class="status-step <?php echo e($status === $order->status ? 'is-active' : (($currentIndex !== false && $index < $currentIndex) ? 'is-done' : '')); ?>"><?php echo e($statusLabels[$status]); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ol>
        <?php endif; ?>
        <?php if($order->cancelled_at): ?>
            <p>Hủy lúc <?php echo e($order->cancelled_at->format('d/m/Y H:i')); ?> · <?php echo e($order->cancellation_reason); ?></p>
        <?php endif; ?>
        <?php if($order->shop_delivered_at): ?>
            <p>Cửa hàng ghi nhận đã giao lúc <?php echo e($order->shop_delivered_at->format('d/m/Y H:i')); ?>.</p>
        <?php endif; ?>
        <?php if($order->customer_received_at): ?>
            <p>Bạn đã xác nhận nhận hàng lúc <?php echo e($order->customer_received_at->format('d/m/Y H:i')); ?>.</p>
        <?php endif; ?>
        <?php if($order->completed_at): ?>
            <p>Hoàn thành lúc <?php echo e($order->completed_at->format('d/m/Y H:i')); ?>.</p>
        <?php endif; ?>
        <?php if(in_array($order->status, ['shipping', 'delivered'], true)): ?>
            <p><?php echo e($order->status === 'shipping' ? 'Đơn đang trên đường giao. Theo dõi tiến trình tại đây.' : 'Vui lòng xác nhận khi bạn đã nhận đủ sản phẩm.'); ?>

            <a href="<?php echo e(route('support.index')); ?>">Hỗ trợ</a></p>
        <?php endif; ?>
        <div class="order-actions">
            <?php if($order->status === 'delivered' && !$order->customer_received_at && !auth()->user()->is_admin): ?>
                <form method="POST" action="<?php echo e(route('orders.confirm', $order->id)); ?>"><?php echo csrf_field(); ?><button class="btn btn-primary">Tôi đã nhận được hàng</button></form>
            <?php endif; ?>
            <?php if($order->canCustomerCancel() && !auth()->user()->is_admin): ?>
                <button type="button" class="btn btn-secondary" id="open-order-cancel">Hủy đơn hàng</button>
                <?php echo $__env->make('orders.cancel', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
            <?php if($order->canReorder()): ?>
                <?php echo $__env->make('orders.reorder', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
        </div>
    </div>

    <?php echo $__env->make('orders.payment', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="order-detail-layout">
        <section class="panel">
            <h2 style="margin-top:0">Sản phẩm đã đặt</h2>
            <div class="order-mini-list">
                <?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="order-mini-item"><img src="<?php echo e($item->product?->thumbnail_url ?? asset('images/product-placeholder.svg')); ?>" alt="<?php echo e($item->product_name); ?>" data-product-image data-fallback-src="<?php echo e(asset('images/product-placeholder.svg')); ?>"><div><strong><?php echo e($item->product_name); ?></strong><small><?php echo e($item->variant_label); ?> · SL <?php echo e($item->quantity); ?></small></div><strong><?php echo e(number_format($item->subtotal)); ?>₫</strong></div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>

        <aside>
            <section class="summary-card" style="position:static;margin-bottom:18px"><h2>Thông tin giao hàng</h2><p><strong><?php echo e($order->full_name); ?></strong></p><p class="page-subtitle"><?php echo e($order->phone); ?><br><?php echo e($order->email); ?><br><?php echo e($order->address); ?></p><?php if($order->note): ?><p class="page-subtitle"><strong>Ghi chú:</strong> <?php echo e($order->note); ?></p><?php endif; ?></section>
            <section class="summary-card" style="position:static"><h2>Thanh toán</h2><div class="summary-line"><span>Tạm tính</span><strong><?php echo e(number_format($order->order_subtotal ?? $order->total_price - $order->shipping_fee)); ?>₫</strong></div><div class="summary-line"><span>Phí vận chuyển</span><strong><?php echo e($order->shipping_fee ? number_format($order->shipping_fee).'₫' : 'Miễn phí'); ?></strong></div><?php if($order->discount_total): ?><div class="summary-line"><span><?php echo e($order->pricing_snapshot['name']); ?></span><strong>−<?php echo e(number_format($order->discount_total)); ?>₫</strong></div><?php endif; ?><div class="summary-total"><span>Tổng cộng</span><strong><?php echo e(number_format($order->total_price)); ?>₫</strong></div><p class="page-subtitle"><?php echo e($order->payment_method_label); ?></p></section>
        </aside>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const cancelDialog = document.getElementById('order-cancel');
    if (cancelDialog) {
        const reason = cancelDialog.querySelector('[name="reason"]');
        const details = cancelDialog.querySelector('[name="details"]');
        const syncReason = () => {
            details.required = reason.value === 'other';
            details.disabled = !details.required;
            details.parentElement.hidden = !details.required;
        };
        reason.addEventListener('change', syncReason);
        syncReason();
        document.getElementById('open-order-cancel').addEventListener('click', () => cancelDialog.showModal());
        cancelDialog.querySelectorAll('[data-close]').forEach(button => button.addEventListener('click', () => cancelDialog.close()));
        if (cancelDialog.dataset.hasErrors === '1') cancelDialog.showModal();
    }
    if (!window.Echo) return;
    window.Echo.private('order.<?php echo e($order->id); ?>').listen('.status.updated', event => {
        const badge = document.getElementById('order-status-badge');
        badge.textContent = event.status_label;
        badge.className = 'status-badge status-' + event.status;
        document.getElementById('order-status-refresh').hidden = false;
        window.Toast?.show('Trạng thái đơn hàng vừa được cập nhật.', 'info');
    });
});
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/orders/show.blade.php ENDPATH**/ ?>