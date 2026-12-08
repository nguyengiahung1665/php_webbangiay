<?php $__env->startSection('title', $product->name); ?>

<?php $__env->startSection('content'); ?>
<div class="container page-shell">
    <ul class="breadcrumb">
        <li><a href="<?php echo e(route('home')); ?>">Trang chủ</a></li>
        <li><a href="<?php echo e(route('products.index')); ?>">Sản phẩm</a></li>
        <?php if($product->category): ?><li><a href="<?php echo e(route('category.products', $product->category->slug)); ?>"><?php echo e($product->category->name); ?></a></li><?php endif; ?>
        <li><?php echo e($product->name); ?></li>
    </ul>

    <div class="product-detail">
        <div class="product-gallery">
            <div class="gallery-main"><img src="<?php echo e($product->thumbnail_url); ?>" alt="<?php echo e($product->name); ?>" id="main-product-image" fetchpriority="high" data-product-image data-fallback-src="<?php echo e(asset('images/product-placeholder.svg')); ?>"></div>
            <?php if($product->images->isNotEmpty()): ?>
                <div class="gallery-thumbs">
                    <button type="button" class="gallery-thumb is-active" aria-pressed="true" data-gallery-thumb data-src="<?php echo e($product->thumbnail_url); ?>" data-alt="<?php echo e($product->name); ?>"><img src="<?php echo e($product->thumbnail_url); ?>" alt="Ảnh chính <?php echo e($product->name); ?>" data-product-image data-fallback-src="<?php echo e(asset('images/product-placeholder.svg')); ?>"></button>
                    <?php $__currentLoopData = $product->images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $image): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <button type="button" class="gallery-thumb" aria-pressed="false" data-gallery-thumb data-src="<?php echo e($image->image_url); ?>" data-alt="<?php echo e($product->name); ?> - ảnh <?php echo e($loop->iteration + 1); ?>"><img src="<?php echo e($image->image_url); ?>" alt="<?php echo e($product->name); ?> - ảnh <?php echo e($loop->iteration + 1); ?>" loading="lazy" data-product-image data-fallback-src="<?php echo e(asset('images/product-placeholder.svg')); ?>"></button>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="detail-info">
            <div class="detail-info__brand"><?php echo e($product->brand->name ?? $product->category->name ?? 'SneakerShop'); ?></div>
            <h1><?php echo e($product->name); ?></h1>
            <div class="detail-rating">
                <span class="rating"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'star','size' => '15']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'star','size' => '15']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?> <?php echo e($product->avg_rating ?: 'Mới'); ?></span>
                <span>·</span><a href="#reviews"><?php echo e($product->reviews->count()); ?> đánh giá</a>
            </div>
            <div class="detail-price">
                <span class="price-current" id="selected-variant-price"><?php echo e(number_format($product->final_price)); ?>₫</span>
                <?php if($product->sale_price): ?><span class="price-old"><?php echo e(number_format($product->price)); ?>₫</span><span class="product-badge product-badge--sale">-<?php echo e($product->sale_percentage); ?>%</span><?php endif; ?>
            </div>
            <?php if($product->description): ?><div class="detail-description"><?php echo e($product->description); ?></div><?php endif; ?>

            <?php
                $sizes = $product->variants->pluck('size')->filter()->unique()->values();
                $colors = $product->variants->filter(fn($variant) => $variant->color_name)
                    ->unique(fn($variant) => $variant->color_name.'|'.$variant->color_code)
                    ->map(fn($variant) => ['color_name' => $variant->color_name, 'color_code' => $variant->color_code])->values();
                $variantsJson = $product->variants->map(fn($variant) => [
                    'id' => $variant->id, 'size' => $variant->size, 'color_name' => $variant->color_name,
                    'color_code' => $variant->color_code, 'stock' => $variant->stock,
                    'price' => $variant->final_price,
                ])->toJson();
                $wished = in_array($product->id, $wishlistProductIds);
            ?>

            <form action="<?php echo e(route('cart.add')); ?>" method="POST" id="add-to-cart-form" data-variants="<?php echo e($variantsJson); ?>" data-authenticated="<?php echo e(auth()->check() ? '1' : '0'); ?>" data-login-url="<?php echo e(route('login')); ?>">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                <input type="hidden" name="product_variant_id" id="selected-variant" value="">

                <?php if($sizes->isNotEmpty()): ?>
                    <div class="option-block"><div class="option-block__head"><strong>Chọn kích cỡ</strong><span>Kích cỡ hết hàng sẽ bị khóa</span></div><div class="variant-options"><?php $__currentLoopData = $sizes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $size): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><button type="button" class="variant-option" aria-pressed="false" data-size="<?php echo e($size); ?>"><?php echo e($size); ?></button><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div></div>
                <?php endif; ?>

                <?php if($colors->isNotEmpty()): ?>
                    <div class="option-block"><div class="option-block__head"><strong>Chọn màu</strong></div><div class="variant-options"><?php $__currentLoopData = $colors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $color): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><button type="button" class="variant-option" aria-pressed="false" data-color-name="<?php echo e($color['color_name']); ?>" data-color-code="<?php echo e($color['color_code']); ?>"><i class="color-dot" style="background:<?php echo e($color['color_code'] ?: '#e5e5e5'); ?>"></i><?php echo e($color['color_name']); ?></button><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div></div>
                <?php endif; ?>

                <p class="variant-stock" id="variant-stock-note" aria-live="polite"></p>
                <p class="field-error" id="variant-error" role="alert" hidden></p>
                <div class="quantity-row"><label for="qty" class="field-label">Số lượng</label><span class="quantity-control"><button type="button" id="qty-minus" aria-label="Giảm số lượng">−</button><input type="number" inputmode="numeric" name="quantity" id="qty" value="1" min="1" max="1" aria-label="Số lượng"><button type="button" id="qty-plus" aria-label="Tăng số lượng">+</button></span></div>

                <div class="purchase-row">
                    <?php if($product->variants->where('stock', '>', 0)->isEmpty()): ?>
                        <button type="button" class="btn btn-primary btn-lg" disabled>Tạm hết hàng</button>
                    <?php else: ?>
                        <button type="submit" class="btn btn-primary btn-lg"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'bag']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'bag']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?> Thêm vào giỏ hàng</button>
                    <?php endif; ?>
                    <button type="submit" form="product-wishlist-form" class="icon-button <?php echo e($wished ? 'is-active' : ''); ?>" aria-label="<?php echo e($wished ? 'Bỏ khỏi' : 'Thêm vào'); ?> yêu thích" aria-pressed="<?php echo e($wished ? 'true' : 'false'); ?>"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'heart']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'heart']); ?>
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
                </div>
            </form>
            <form method="POST" action="<?php echo e(route('wishlist.toggle', $product->id)); ?>" id="product-wishlist-form" data-wishlist-form><?php echo csrf_field(); ?></form>

            <div class="detail-trust">
                <div><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'truck']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'truck']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><span>Miễn phí giao từ 500.000₫</span></div>
                <div><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'mail']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'mail']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><a href="<?php echo e(route('support.index')); ?>">Hỏi cửa hàng</a></div>
            </div>
        </div>
    </div>

    <section class="section" id="reviews">
        <div class="section-heading"><div><p class="eyebrow">Trải nghiệm thực tế</p><h2>Đánh giá sản phẩm</h2></div></div>
        <div class="reviews-layout">
            <div class="review-summary">
                <div class="review-score"><?php echo e($product->avg_rating ?: '—'); ?></div>
                <div class="rating" style="margin:10px 0"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'star','size' => '17']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'star','size' => '17']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?> <?php echo e($product->reviews->count()); ?> đánh giá</div>
                <p class="page-subtitle">Phản hồi từ khách hàng đã mua sản phẩm.</p>
            </div>
            <div>
                <?php if(auth()->guard()->check()): ?>
                    <?php
                        $hasBought = auth()->user()->orders()->whereHas('items', fn($query) => $query->where('product_id', $product->id))->exists();
                        $hasReviewed = auth()->user()->reviews()->where('product_id', $product->id)->exists();
                    ?>
                    <?php if($hasBought && !$hasReviewed): ?>
                        <div class="review-form" style="margin-bottom:18px">
                            <h3>Viết đánh giá</h3>
                            <form method="POST" action="<?php echo e(route('reviews.store', $product->slug)); ?>"><?php echo csrf_field(); ?>
                                <div class="form-group"><label>Điểm đánh giá</label><div class="star-rating"><?php for($rating = 5; $rating >= 1; $rating--): ?><input type="radio" name="rating" value="<?php echo e($rating); ?>" id="star<?php echo e($rating); ?>" <?php if($rating === 5): echo 'checked'; endif; ?>><label for="star<?php echo e($rating); ?>"><span aria-hidden="true">★</span><span class="sr-only"><?php echo e($rating); ?> sao</span></label><?php endfor; ?></div></div>
                                <div class="form-group"><label for="comment">Nhận xét</label><textarea name="comment" id="comment" class="form-control" maxlength="500" placeholder="Chia sẻ cảm nhận của bạn..."></textarea></div>
                                <button type="submit" class="btn btn-primary">Gửi đánh giá</button>
                            </form>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert"><a href="<?php echo e(route('login')); ?>" class="auth-link">Đăng nhập</a> để viết đánh giá sau khi mua hàng.</div>
                <?php endif; ?>

                <div class="review-list">
                    <?php $__empty_1 = true; $__currentLoopData = $product->reviews; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $review): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <article class="review-card"><div class="review-card__head"><strong><?php echo e($review->user->name ?? 'Khách hàng'); ?></strong><span class="date"><?php echo e($review->created_at->format('d/m/Y')); ?></span></div><div class="stars" aria-label="<?php echo e($review->rating); ?> trên 5 sao"><?php echo e(str_repeat('★', $review->rating)); ?><?php echo e(str_repeat('☆', 5 - $review->rating)); ?></div><?php if($review->comment): ?><div class="comment"><?php echo e($review->comment); ?></div><?php endif; ?></article>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="empty-state"><h2>Chưa có đánh giá</h2><p>Hãy là người đầu tiên chia sẻ trải nghiệm về sản phẩm này.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <?php if($relatedProducts->isNotEmpty()): ?>
    <section class="section">
        <div class="section-heading"><div><p class="eyebrow">Có thể bạn sẽ thích</p><h2>Sản phẩm liên quan</h2></div><a href="<?php echo e($product->category ? route('category.products', $product->category->slug) : route('products.index')); ?>" class="text-link">Xem thêm <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'arrow-right','size' => '17']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'arrow-right','size' => '17']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></a></div>
        <div class="product-grid"><?php $__currentLoopData = $relatedProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $related): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if (isset($component)) { $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.product-card','data' => ['product' => $related,'wished' => in_array($related->id, $wishlistProductIds)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('product-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['product' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($related),'wished' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(in_array($related->id, $wishlistProductIds))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $attributes = $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $component = $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
    </section>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/products/show.blade.php ENDPATH**/ ?>