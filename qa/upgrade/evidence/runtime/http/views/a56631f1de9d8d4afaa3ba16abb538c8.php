<?php $__env->startSection('title', 'Chi tiết người dùng'); ?>
<?php $__env->startSection('content'); ?>
<div class="page-header"><h2><?php echo e($user->name); ?></h2><a href="<?php echo e(route('admin.users.index')); ?>" class="btn btn-secondary">Danh sách người dùng</a></div>
<div class="card">
    <p><?php echo e($user->email); ?> · <?php echo e($user->is_admin ? 'Admin' : 'Khách hàng'); ?> · <?php echo e($user->locked_at ? 'Đã khóa' : 'Hoạt động'); ?></p>
    <p>Tạo <?php echo e($user->created_at->format('d/m/Y H:i')); ?> · Đăng nhập gần nhất <?php echo e($user->last_login_at?->format('d/m/Y H:i') ?? '—'); ?></p>
    <p><?php echo e($user->orders_count); ?> đơn · <?php echo e(number_format($user->confirmed_total ?? 0)); ?>₫ từ đơn hoàn thành hai phía</p>
    <p>Cấp hiện tại <?php echo e($tier?->name ?? 'Thành viên'); ?></p>
    <?php if(!$user->is_admin): ?>
        <form method="POST" action="<?php echo e(route('admin.users.lock', $user)); ?>"><?php echo csrf_field(); ?>
            <input type="hidden" name="locked" value="<?php echo e($user->locked_at ? 0 : 1); ?>">
            <button class="btn btn-secondary"><?php echo e($user->locked_at ? 'Mở khóa tài khoản' : 'Khóa tài khoản'); ?></button>
        </form>
    <?php endif; ?>
</div>
<div class="card">
    <h3>Lịch sử mua hàng</h3>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Đơn hàng của người dùng"><table><thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Trạng thái</th><th>Tổng</th></tr></thead><tbody>
        <?php $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><td><a href="<?php echo e(route('admin.orders.show', $order)); ?>"><?php echo e($order->order_code); ?></a></td><td><?php echo e($order->created_at->format('d/m/Y')); ?></td><td><?php echo e($order->status_label); ?></td><td><?php echo e(number_format($order->total_price)); ?>₫</td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody></table></div><?php echo e($orders->links()); ?>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/users/show.blade.php ENDPATH**/ ?>