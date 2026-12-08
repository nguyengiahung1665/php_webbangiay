<?php $__env->startSection('title', 'Quản lý Danh mục'); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <h2>📁 Quản lý Danh mục</h2>
        <a href="/admin/danh-muc/tao" class="btn btn-primary">+ Thêm danh mục</a>
    </div>

    <div class="card">
        <div class="table-wrap" tabindex="0" role="region" aria-label="Danh mục">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên danh mục</th>
                        <th>Slug</th>
                        <th>Số sản phẩm</th>
                        <th>Trạng thái</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><?php echo e($cat->id); ?></td>
                            <td style="font-weight: 500;"><?php echo e($cat->name); ?></td>
                            <td style="font-size: 13px; color: #666;"><?php echo e($cat->slug); ?></td>
                            <td><?php echo e($cat->products()->count()); ?></td>
                            <td>
                                <span class="badge badge-<?php echo e($cat->status ? 'green' : 'red'); ?>">
                                    <?php echo e($cat->status ? 'Hiện' : 'Ẩn'); ?>

                                </span>
                            </td>
                            <td>
                                <a href="/admin/danh-muc/<?php echo e($cat->id); ?>/sua" class="btn btn-sm btn-warning">Sửa</a>
                                <form method="POST" action="/admin/danh-muc/<?php echo e($cat->id); ?>/xoa" style="display:inline" data-confirm-title="Xóa danh mục" data-confirm="Bạn có chắc muốn xóa danh mục '<?php echo e($cat->name); ?>'?" data-confirm-text="Xóa" data-confirm-type="danger">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
        <div class="pagination"><?php echo e($categories->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/categories/index.blade.php ENDPATH**/ ?>