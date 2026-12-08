<?php $__env->startSection('title', 'Sửa thương hiệu'); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <h2>✏️ Sửa thương hiệu</h2>
        <a href="/admin/thuong-hieu" class="btn btn-secondary">← Quay lại</a>
    </div>

    <div class="card" style="max-width: 600px;">
        <form method="POST" action="/admin/thuong-hieu/<?php echo e($brand->id); ?>/sua" id="brand-edit-form" data-unsaved-warning>
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="admin-field-name">Tên thương hiệu *</label>
                <input type="text" id="admin-field-name" name="name" class="form-control" value="<?php echo e(old('name', $brand->name)); ?>" required>
            </div>
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="hidden" name="status" value="0">
                    <input type="checkbox" name="status" value="1" <?php echo e($brand->status ? 'checked' : ''); ?>> Hiển thị
                </label>
            </div>
            <button type="submit" class="btn btn-primary">Cập nhật</button>
                <a href="/admin/thuong-hieu" class="btn btn-secondary" data-cancel-form="brand-edit-form">Hủy</a>
        </form>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/brands/edit.blade.php ENDPATH**/ ?>