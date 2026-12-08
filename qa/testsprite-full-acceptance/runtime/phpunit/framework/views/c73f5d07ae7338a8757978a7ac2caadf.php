<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['product', 'featured' => false, 'wished' => false, 'removeOnToggle' => false]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['product', 'featured' => false, 'wished' => false, 'removeOnToggle' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<article class="product-card">
    <div class="product-card__media">
        <a href="<?php echo e(route('products.show', $product->slug)); ?>" class="product-card__image-link" aria-label="Xem <?php echo e($product->name); ?>">
            <img src="<?php echo e($product->thumbnail_url); ?>" alt="<?php echo e($product->name); ?>" loading="lazy" decoding="async" width="450" height="360" data-product-image data-fallback-src="<?php echo e(asset('images/product-placeholder.svg')); ?>">
        </a>
        <div class="product-card__badges">
            <?php if($product->sale_price): ?><span class="product-badge product-badge--sale">-<?php echo e($product->sale_percentage); ?>%</span><?php endif; ?>
            <?php if($featured || $product->featured): ?><span class="product-badge">Nổi bật</span><?php endif; ?>
        </div>
            <form method="POST" action="<?php echo e(route('wishlist.toggle', $product->id)); ?>" class="product-card__wishlist" data-wishlist-form data-remove-card="<?php echo e($removeOnToggle ? '1' : '0'); ?>">
                <?php echo csrf_field(); ?>
                <button type="submit" class="icon-button <?php echo e($wished ? 'is-active' : ''); ?>" aria-label="<?php echo e($wished ? 'Bỏ khỏi' : 'Thêm vào'); ?> yêu thích" aria-pressed="<?php echo e($wished ? 'true' : 'false'); ?>">
                    <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'heart','size' => '19']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'heart','size' => '19']); ?>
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
                </button>
            </form>
    </div>
    <div class="product-card__body">
        <div class="product-card__eyebrow"><?php echo e($product->brand->name ?? $product->category->name ?? 'SneakerShop'); ?></div>
        <h3 class="product-card__name"><a href="<?php echo e(route('products.show', $product->slug)); ?>"><?php echo e($product->name); ?></a></h3>
        <div class="product-card__meta">
            <div class="price-group">
                <span class="price-current"><?php echo e(number_format($product->final_price)); ?>₫</span>
                <?php if($product->sale_price): ?><span class="price-old"><?php echo e(number_format($product->price)); ?>₫</span><?php endif; ?>
            </div>
            <?php if($product->avg_rating > 0): ?>
                <span class="rating"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'star','size' => '14']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'star','size' => '14']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?> <?php echo e($product->avg_rating); ?></span>
            <?php endif; ?>
        </div>
    </div>
</article>
<?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/components/product-card.blade.php ENDPATH**/ ?>