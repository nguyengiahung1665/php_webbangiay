<?php $__env->startSection('title', 'Sửa danh mục'); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <h2>✏️ Sửa danh mục</h2>
        <a href="/admin/danh-muc" class="btn btn-secondary">← Quay lại</a>
    </div>

    <div class="card" style="max-width: 600px;">
        <form method="POST" action="/admin/danh-muc/<?php echo e($category->id); ?>/sua" id="category-edit-form" data-unsaved-warning>
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="admin-field-name">Tên danh mục *</label>
                <input type="text" id="admin-field-name" name="name" class="form-control" value="<?php echo e(old('name', $category->name)); ?>" required>
            </div>
            <div class="form-group">
                <label for="admin-field-description">Mô tả</label>
                <textarea id="admin-field-description" name="description" class="form-control"
                    rows="3"><?php echo e(old('description', $category->description)); ?></textarea>
                <?php $__errorArgs = ['description'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error" role="alert"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="hidden" name="status" value="0">
                    <input type="checkbox" name="status" value="1" <?php echo e($category->status ? 'checked' : ''); ?>> Hiển thị
                </label>
            </div>
            <button type="submit" class="btn btn-primary">Cập nhật</button>
                <a href="/admin/danh-muc" class="btn btn-secondary" data-cancel-form="category-edit-form">Hủy</a>
        </form>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/categories/edit.blade.php ENDPATH**/ ?>