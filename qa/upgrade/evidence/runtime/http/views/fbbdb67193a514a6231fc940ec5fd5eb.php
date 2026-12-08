<?php $__env->startSection('title', 'Thêm danh mục'); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <h2>➕ Thêm danh mục</h2>
        <a href="/admin/danh-muc" class="btn btn-secondary">← Quay lại</a>
    </div>

    <div class="card" style="max-width: 600px;">
        <form method="POST" action="/admin/danh-muc" id="category-form" data-unsaved-warning>
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="admin-field-name">Tên danh mục *</label>
                <input type="text" id="admin-field-name" name="name" class="form-control" value="<?php echo e(old('name')); ?>" required>
                <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error" role="alert"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div class="form-group">
                <label for="admin-field-description">Mô tả</label>
                <textarea id="admin-field-description" name="description" class="form-control" rows="3"><?php echo e(old('description')); ?></textarea>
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
                    <input type="checkbox" name="status" value="1" checked> Hiển thị
                </label>
            </div>
            <button type="submit" class="btn btn-primary">Lưu</button>
                <a href="/admin/danh-muc" class="btn btn-secondary" data-cancel-form="category-form">Hủy</a>
            <button type="button" class="btn btn-sm btn-secondary"
                onclick="ConfirmModal.open({title:'Xóa dữ liệu đã nhập',message:'Bạn có chắc muốn xóa toàn bộ dữ liệu đã nhập?',confirmText:'Xóa dữ liệu',type:'danger',onConfirm:()=>{AdminFormDraft.clear('category');document.getElementById('category-form').reset();}})">🗑️
                Xóa dữ liệu nháp</button>
        </form>
    </div>

    <script src="<?php echo e(asset('js/admin-form-draft.js')); ?>"></script>
    <script>
        if (window.AdminFormDraft) {
            AdminFormDraft.autoSave(document.getElementById('category-form'), 'category');
        }
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/categories/create.blade.php ENDPATH**/ ?>