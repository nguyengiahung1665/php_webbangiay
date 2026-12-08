<?php $__env->startSection('title', 'Đơn hàng của tôi'); ?>

<?php $__env->startSection('content'); ?>
<div class="container page-shell">
    <ul class="breadcrumb"><li><a href="<?php echo e(route('home')); ?>">Trang chủ</a></li><li>Đơn hàng</li></ul>
    <header class="page-header"><div><p class="eyebrow">Lịch sử mua sắm</p><h1 class="page-title">ĐƠN HÀNG CỦA TÔI</h1><p class="page-subtitle">Theo dõi trạng thái và xem lại sản phẩm đã đặt.</p></div></header>

    <nav class="order-actions" aria-label="Lọc đơn hàng">
        <?php $__currentLoopData = ['all' => 'Tất cả', 'shipping' => 'Đang giao', 'delivered' => 'Đã giao', 'cancelled' => 'Đơn đã hủy']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tab => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route('orders.index', $tab === 'all' ? [] : ['tab' => $tab])); ?>" <?php if(request('tab', 'all') === $tab): ?> aria-current="page" <?php endif; ?> class="btn btn-<?php echo e(request('tab', 'all') === $tab ? 'primary' : 'secondary'); ?> btn-sm"><?php echo e($label); ?></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </nav>
    <?php if($orders->isNotEmpty()): ?>
        <div class="table-wrap shop-order-list" tabindex="0" role="region" aria-label="Lịch sử đơn hàng"><table><thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Sản phẩm</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead><tbody>
            <?php $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr><td><strong><?php echo e($order->order_code); ?></strong></td><td><?php echo e($order->created_at->format('d/m/Y H:i')); ?></td><td><?php echo e($order->items->pluck('product_name')->implode(', ')); ?></td><td><strong><?php echo e(number_format($order->total_price)); ?>₫</strong></td><td><span class="status-badge status-<?php echo e($order->status); ?>"><?php echo e($order->status_label); ?></span><?php if($order->completed_at): ?><br><small><?php echo e($order->completed_at->format('d/m/Y H:i')); ?></small><?php elseif($order->cancelled_at): ?><br><small><?php echo e($order->cancelled_at->format('d/m/Y H:i')); ?> · <?php echo e($order->cancellation_reason); ?></small><?php endif; ?></td><td><a href="<?php echo e(route('orders.show', $order->id)); ?>" class="btn btn-secondary btn-sm">Xem chi tiết <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'arrow-right','size' => '14']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'arrow-right','size' => '14']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></a><?php if($order->canReorder()): ?> <?php echo $__env->make('orders.reorder', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?> <?php endif; ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody></table></div>
        <?php echo e($orders->links('partials.pagination')); ?>

    <?php else: ?>
        <div class="empty-state"><div class="empty-state__icon"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'package','size' => '32']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'package','size' => '32']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></div><h2>Chưa có đơn hàng</h2><p>Đơn hàng sau khi đặt sẽ xuất hiện tại đây để bạn tiện theo dõi.</p><a href="<?php echo e(route('products.index')); ?>" class="btn btn-primary">Bắt đầu mua sắm</a></div>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/orders/index.blade.php ENDPATH**/ ?>