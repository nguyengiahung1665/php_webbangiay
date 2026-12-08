<?php $__env->startSection('title', 'Quản lý Đơn hàng'); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <h2>📦 Quản lý Đơn hàng</h2>
    </div>

    
    <div id="realtime-order-alert"></div>

    <div class="card">
        <form method="GET" style="display: flex; gap: 10px; margin-bottom: 16px;">
            <select name="status" aria-label="Lọc theo trạng thái đơn" class="form-control" style="max-width: 200px;" onchange="this.form.submit()">
                <option value="">Tất cả trạng thái</option>
                <?php $__currentLoopData = \App\Models\Order::LABELS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($status); ?>" <?php if(request('status') === $status): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <option value="both_confirmed" <?php if(request('status') === 'both_confirmed'): echo 'selected'; endif; ?>>Đã giao · đủ hai xác nhận</option>
            </select>
            <a href="/admin/don-hang" class="btn btn-sm btn-secondary">Reset</a>
        </form>

        <div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách đơn hàng">
            <table>
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Email</th>
                        <th>SĐT</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Ngày đặt</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td style="font-weight: 600;"><?php echo e($order->order_code); ?></td>
                            <td><?php echo e($order->full_name); ?></td>
                            <td style="font-size: 13px;"><?php echo e($order->email); ?></td>
                            <td><?php echo e($order->phone); ?></td>
                            <td style="font-weight: 600;"><?php echo e(number_format($order->total_price)); ?>₫</td>
                            <td>
                                <span
                                    class="badge badge-<?php echo e($order->status_color); ?>">
                                    <?php echo e($order->status_label); ?>

                                </span>
                                <?php if($order->cancellation_reason): ?><br><small><?php echo e($order->cancellation_reason); ?></small><?php endif; ?>
                            </td>
                            <td style="font-size: 13px; color: #666;"><?php echo e($order->created_at->format('d/m/Y H:i')); ?></td>
                            <td><a href="/admin/don-hang/<?php echo e($order->id); ?>" class="btn btn-sm btn-primary">Chi tiết</a></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
        <div class="pagination"><?php echo e($orders->links()); ?></div>
    </div>

    
    <?php $__env->startPush('scripts'); ?>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (!window.Echo) return; // Chưa cấu hình Reverb -> bỏ qua, không lỗi

                window.Echo.private('admin.orders')
                    .listen('.order.placed', (e) => {
                        const box = document.getElementById('realtime-order-alert');
                        const item = document.createElement('div');
                        item.className = 'alert alert-success';
                        item.style.cssText = 'margin-bottom: 12px; cursor: pointer;';
                        item.textContent = `🔔 Đơn hàng mới #${e.order_code} từ ${e.full_name} - ${Number(e.total_price).toLocaleString('vi-VN')}₫ lúc ${e.created_at}`;
                        item.addEventListener('click', () => { location.href = `/admin/don-hang/${Number(e.id)}`; });
                        box.prepend(item);
                    });
            });
        </script>
    <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/orders/index.blade.php ENDPATH**/ ?>