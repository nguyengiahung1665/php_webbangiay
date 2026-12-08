<?php $__env->startSection('title', 'Tìm sản phẩm bằng ảnh'); ?>
<?php $__env->startSection('content'); ?>
<div class="container page-shell">
    <header class="page-header"><div><h1 class="page-title">Tìm sản phẩm bằng ảnh</h1><p class="page-subtitle">Tìm ảnh trùng hoặc gần giống ảnh trong catalog đang bán của SneakerShop.</p></div></header>
    <form class="panel visual-search-form" method="POST" action="<?php echo e(route('products.visual.search')); ?>" enctype="multipart/form-data" data-image-preview data-submit-lock="Đang tìm sản phẩm…">
        <?php echo csrf_field(); ?>
        <label for="visual-photo">Chọn ảnh JPEG, PNG hoặc WebP, tối đa 6 MB</label>
        <input class="form-control" type="file" name="photo" id="visual-photo" accept="image/jpeg,image/png,image/webp" required>
        <img class="upload-preview" alt="Ảnh tìm kiếm xem trước" hidden>
        <?php $__errorArgs = ['photo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error" role="alert"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Tìm sản phẩm tương tự</button>
            <button class="btn btn-secondary" type="button" data-clear-image hidden>Chọn lại ảnh</button>
            <a class="text-link" href="<?php echo e(route('products.index')); ?>">Tìm bằng từ khóa</a>
        </div>
    </form>
    <?php if(isset($products)): ?>
        <section class="section" aria-label="Kết quả tìm bằng ảnh">
            <?php if($products->isEmpty()): ?>
                <div class="empty-state"><h2>Chưa tìm thấy sản phẩm tương tự trong SneakerShop.</h2><p>Thử ảnh rõ hơn hoặc tìm bằng từ khóa.</p></div>
            <?php else: ?>
                <div class="section-heading"><h2>Sản phẩm phù hợp</h2></div>
                <div class="product-grid">
                    <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if (isset($component)) { $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.product-card','data' => ['product' => $product,'wished' => in_array($product->id, $wishlistProductIds)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('product-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['product' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($product),'wished' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(in_array($product->id, $wishlistProductIds))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $attributes = $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $component = $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/products/visual-search.blade.php ENDPATH**/ ?>