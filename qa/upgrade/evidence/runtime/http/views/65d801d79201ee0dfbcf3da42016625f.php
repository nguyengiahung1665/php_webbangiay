<?php $__env->startSection('title', 'Quản lý Thương hiệu'); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <h2>🏷️ Quản lý Thương hiệu</h2>
        <a href="/admin/thuong-hieu/tao" class="btn btn-primary">+ Thêm thương hiệu</a>
    </div>

    <div class="card">
        <div class="table-wrap" tabindex="0" role="region" aria-label="Thương hiệu">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên thương hiệu</th>
                        <th>Slug</th>
                        <th>Số sản phẩm</th>
                        <th>Trạng thái</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $brands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $brand): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><?php echo e($brand->id); ?></td>
                            <td style="font-weight: 500;"><?php echo e($brand->name); ?></td>
                            <td style="font-size: 13px; color: #666;"><?php echo e($brand->slug); ?></td>
                            <td><?php echo e($brand->products()->count()); ?></td>
                            <td>
                                <span class="badge badge-<?php echo e($brand->status ? 'green' : 'red'); ?>">
                                    <?php echo e($brand->status ? 'Hiện' : 'Ẩn'); ?>

                                </span>
                            </td>
                            <td>
                                <a href="/admin/thuong-hieu/<?php echo e($brand->id); ?>/sua" class="btn btn-sm btn-warning">Sửa</a>
                                <form method="POST" action="/admin/thuong-hieu/<?php echo e($brand->id); ?>/xoa" style="display:inline" data-confirm-title="Xóa thương hiệu" data-confirm="Bạn có chắc muốn xóa thương hiệu '<?php echo e($brand->name); ?>'?" data-confirm-text="Xóa" data-confirm-type="danger">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
        <div class="pagination"><?php echo e($brands->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/brands/index.blade.php ENDPATH**/ ?>