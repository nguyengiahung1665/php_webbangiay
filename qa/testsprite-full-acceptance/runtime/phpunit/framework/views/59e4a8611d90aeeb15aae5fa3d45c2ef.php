<?php $__env->startSection('title', 'Quản lý Người dùng'); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <h2>👤 Quản lý Người dùng</h2>
    </div>

    <div class="card">
        <form method="GET" class="order-actions">
            <input name="q" class="form-control" value="<?php echo e(request('q')); ?>" placeholder="Tên hoặc email" aria-label="Tìm người dùng">
            <select name="role" class="form-control" aria-label="Vai trò">
                <option value="">Mọi vai trò</option><option value="admin" <?php if(request('role') === 'admin'): echo 'selected'; endif; ?>>Admin</option><option value="customer" <?php if(request('role') === 'customer'): echo 'selected'; endif; ?>>Khách hàng</option>
            </select>
            <select name="state" class="form-control" aria-label="Trạng thái">
                <option value="">Mọi trạng thái</option><option value="active" <?php if(request('state') === 'active'): echo 'selected'; endif; ?>>Hoạt động</option><option value="locked" <?php if(request('state') === 'locked'): echo 'selected'; endif; ?>>Đã khóa</option>
            </select>
            <button class="btn btn-primary">Lọc</button>
        </form>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách người dùng">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên</th>
                        <th>Email</th>
                        <th>SĐT</th>
                        <th>Địa chỉ</th>
                        <th>Admin</th>
                        <th>Ngày tạo</th><th>Trạng thái</th><th>Số đơn</th><th>Tổng hoàn thành</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><?php echo e($user->id); ?></td>
                            <td style="font-weight: 500;"><a href="<?php echo e(route('admin.users.show', $user)); ?>"><?php echo e($user->name); ?></a></td>
                            <td><?php echo e($user->email); ?></td>
                            <td><?php echo e($user->phone ?? '—'); ?></td>
                            <td style="font-size: 13px; max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                                <?php echo e($user->address ?? '—'); ?></td>
                            <td>
                                <span class="badge badge-<?php echo e($user->is_admin ? 'green' : 'yellow'); ?>">
                                    <?php echo e($user->is_admin ? 'Admin' : 'User'); ?>

                                </span>
                            </td>
                            <td style="font-size: 13px; color: #666;"><?php echo e($user->created_at->format('d/m/Y')); ?></td><td><?php echo e($user->locked_at ? 'Đã khóa' : 'Hoạt động'); ?></td><td><?php echo e($user->orders_count); ?></td><td><?php echo e(number_format($user->confirmed_total ?? 0)); ?>₫</td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
        <div class="pagination"><?php echo e($users->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/users/index.blade.php ENDPATH**/ ?>