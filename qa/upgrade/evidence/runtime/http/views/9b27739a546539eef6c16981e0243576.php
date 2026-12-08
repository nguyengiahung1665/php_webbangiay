<?php $__env->startSection('title', 'Khuyến mãi và mã giảm giá'); ?>
<?php $__env->startSection('content'); ?>
<div class="card">
    <div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách khuyến mãi"><table><thead><tr><th>Chương trình</th><th>Mã</th><th>Lượt đã dùng</th><th>Trạng thái</th><th></th></tr></thead><tbody>
        <?php $__currentLoopData = $promotions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $promotion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr><td><?php echo e($promotion->name); ?></td><td><?php echo e($promotion->code ?? 'Tự động'); ?></td><td><?php echo e($promotion->redeemed_count); ?> / <?php echo e($promotion->usage_limit ?? 'Không giới hạn'); ?></td><td><?php echo e($promotion->active ? 'Bật' : 'Tạm dừng'); ?></td><td><a href="<?php echo e(route('admin.promotions.index', ['edit' => $promotion->id])); ?>">Sửa</a></td></tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody></table></div><?php echo e($promotions->links()); ?>

</div>
<div class="card">
    <h3><?php echo e($editing->exists ? 'Sửa chương trình' : 'Tạo chương trình'); ?></h3>
    <?php if($errors->any()): ?><ul role="alert"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($error); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul><?php endif; ?>
    <form method="POST" action="<?php echo e(route('admin.promotions.save', $editing->exists ? $editing : [])); ?>" class="manage-form">
        <?php echo csrf_field(); ?>
        <label>Tên chương trình <input name="name" class="form-control" required maxlength="120" value="<?php echo e(old('name', $editing->name)); ?>"></label>
        <label>Mô tả <textarea name="description" class="form-control" maxlength="2000"><?php echo e(old('description', $editing->description)); ?></textarea></label>
        <label>Mã giảm giá <input name="code" class="form-control" maxlength="40" placeholder="Để trống nếu tự động" value="<?php echo e(old('code', $editing->code)); ?>"></label>
        <label>Đơn tối thiểu <input name="min_order" type="number" min="0" required class="form-control" value="<?php echo e(old('min_order', $editing->min_order ?? 0)); ?>"></label>
        <label>Tổng lượt dùng <input name="usage_limit" type="number" min="1" class="form-control" value="<?php echo e(old('usage_limit', $editing->usage_limit)); ?>"></label>
        <label>Tối đa mỗi khách <input name="customer_limit" type="number" min="1" class="form-control" value="<?php echo e(old('customer_limit', $editing->customer_limit)); ?>"></label>
        <label>Khách đủ điều kiện <select name="audience" class="form-control">
            <?php $__currentLoopData = ['all'=>'Tất cả','new'=>'Chưa từng đặt hàng','loyal'=>'Có cấp thân thiết và đơn hoàn thành']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key=>$name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($key); ?>" <?php if(old('audience', $editing->audience ?? 'all') === $key): echo 'selected'; endif; ?>><?php echo e($name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select></label>
        <?php $__currentLoopData = $scopes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => [$name, $options]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <label><?php echo e($name); ?> <select class="form-control" name="<?php echo e($field); ?>[]" multiple size="4">
                <?php $__currentLoopData = $options; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(in_array($id, old($field, $editing->$field ?? []))): echo 'selected'; endif; ?>><?php echo e($option); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select></label>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <p>Để trống phạm vi để áp dụng cho tất cả. Nếu chọn nhiều nhóm, sản phẩm cần thuộc từng nhóm đã chọn.</p>
        <?php echo $__env->make('admin.benefits.value', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="order-actions"><button class="btn btn-primary">Lưu chương trình</button><?php if($editing->exists): ?><a class="btn btn-secondary" href="<?php echo e(route('admin.promotions.index')); ?>">Tạo chương trình khác</a><?php endif; ?></div>
    </form>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/benefits/promotions.blade.php ENDPATH**/ ?>