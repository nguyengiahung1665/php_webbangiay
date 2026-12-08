

<?php $__env->startSection('title', 'Giỏ hàng'); ?>

<?php $__env->startSection('content'); ?>
<div class="container page-shell">
    <ul class="breadcrumb">
        <li><a href="<?php echo e(route('home')); ?>">Trang chủ</a></li>
        <li>Giỏ hàng</li>
    </ul>
    <header class="page-header">
        <div>
            <p class="eyebrow">Đơn hàng của bạn</p>
            <h1 class="page-title">GIỎ HÀNG</h1>
            <p class="page-subtitle"><?php echo e($cartItems->sum('quantity')); ?> sản phẩm đã chọn</p>
        </div>
    </header>

    <?php if($cartItems->isNotEmpty()): ?>
    <?php $shippingFee = $subtotal >= 500000 ? 0 : 30000; ?>
    <div class="two-column-layout">
        <div class="cart-list">
            <?php $__currentLoopData = $cartItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <article class="cart-item">
                <a href="<?php echo e(route('products.show', ($item->product?->slug ?? ''))); ?>" class="cart-item__image"><img src="<?php echo e(($item->product?->thumbnail_url ?? asset('images/product-placeholder.svg'))); ?>" alt="<?php echo e(($item->product?->name ?? 'Sản phẩm ngừng bán')); ?>" data-product-image data-fallback-src="<?php echo e(asset('images/product-placeholder.svg')); ?>"></a>
                <div class="cart-item__body">
                    <h2><a href="<?php echo e(route('products.show', ($item->product?->slug ?? ''))); ?>"><?php echo e(($item->product?->name ?? 'Sản phẩm ngừng bán')); ?></a></h2>
                    <div class="cart-item__variant">
                        <?php if($item->variant?->size): ?><span>Size <?php echo e($item->variant->size); ?></span><?php endif; ?>
                        <?php if($item->variant?->color_name): ?><span> · <?php echo e($item->variant->color_name); ?></span><?php endif; ?>
                    </div>
                    <div class="cart-item__bottom">
                        <span class="cart-item__price"><?php echo e(number_format(($item->variant?->final_price ?? 0))); ?>₫</span>
                        <form method="POST" action="<?php echo e(route('cart.update', $item->id)); ?>" class="form-actions"><?php echo csrf_field(); ?>
                            <span class="quantity-control"><button type="button" data-cart-qty="minus" aria-label="Giảm số lượng">−</button><input type="number" name="quantity" value="<?php echo e($item->quantity); ?>" min="1" max="<?php echo e($item->variant?->stock ?? 99); ?>" aria-label="Số lượng <?php echo e(($item->product?->name ?? 'Sản phẩm ngừng bán')); ?>"><button type="button" data-cart-qty="plus" aria-label="Tăng số lượng">+</button></span>
                            <button type="submit" class="btn btn-secondary btn-sm">Cập nhật</button>
                        </form>
                        <form method="POST" action="<?php echo e(route('wishlist.toggle', $item->product->id)); ?>" data-wishlist-form><?php echo csrf_field(); ?><button type="submit" class="btn btn-secondary btn-sm"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'heart','size' => '15']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'heart','size' => '15']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?> Lưu yêu thích</button></form>
                    </div>
                </div>
                <div class="cart-item__aside">
                    <strong class="cart-item__subtotal"><?php echo e(number_format($item->subtotal)); ?>₫</strong>
                    <form method="POST" action="<?php echo e(route('cart.remove', $item->id)); ?>" data-confirm-title="Xóa khỏi giỏ hàng" data-confirm="Bạn có chắc muốn xóa '<?php echo e(($item->product?->name ?? 'Sản phẩm ngừng bán')); ?>' khỏi giỏ hàng?" data-confirm-text="Xóa" data-confirm-type="danger"><?php echo csrf_field(); ?><button type="submit" class="icon-button remove-button" aria-label="Xóa <?php echo e(($item->product?->name ?? 'Sản phẩm ngừng bán')); ?>"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'trash','size' => '18']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'trash','size' => '18']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></button></form>
                </div>
            </article>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <aside class="summary-card">
            <h2>Tóm tắt đơn hàng</h2>
            <div class="summary-line"><span>Tạm tính</span><strong><?php echo e(number_format($subtotal)); ?>₫</strong></div>
            <div class="summary-line"><span>Phí vận chuyển</span><strong><?php echo e($shippingFee ? number_format($shippingFee).'₫' : 'Miễn phí'); ?></strong></div>
            <?php if($shippingFee): ?><p class="page-subtitle">Mua thêm <?php echo e(number_format(500000 - $subtotal)); ?>₫ để được miễn phí giao hàng.</p><?php endif; ?>
            <div class="summary-total"><span>Tổng cộng</span><strong><?php echo e(number_format($subtotal + $shippingFee)); ?>₫</strong></div>
            <a href="<?php echo e(route('checkout.index')); ?>" class="btn btn-primary btn-lg btn-block">Tiến hành đặt hàng <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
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
<?php endif; ?></a>
            <a href="<?php echo e(route('products.index')); ?>" class="btn btn-secondary btn-block" style="margin-top:10px">Tiếp tục mua sắm</a>
        </aside>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <div class="empty-state__icon"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'bag','size' => '32']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'bag','size' => '32']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></div>
        <h2>Giỏ hàng của bạn đang trống</h2>
        <p>Khám phá bộ sưu tập và thêm những đôi giày phù hợp với phong cách của bạn.</p><a href="<?php echo e(route('products.index')); ?>" class="btn btn-primary">Khám phá sản phẩm</a>
    </div>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
    document.querySelectorAll('[data-cart-qty]').forEach(button => button.addEventListener('click', () => {
        const input = button.closest('.quantity-control').querySelector('input');
        const min = Number(input.min || 1),
            max = Number(input.max || 99),
            step = button.dataset.cartQty === 'plus' ? 1 : -1;
        input.value = Math.min(max, Math.max(min, Number(input.value || min) + step));
    }));
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/cart/index.blade.php ENDPATH**/ ?>