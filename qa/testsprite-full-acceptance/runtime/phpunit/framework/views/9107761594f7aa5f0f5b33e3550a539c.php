<?php $__env->startSection('title', 'Dashboard'); ?>
<?php $__env->startSection('content'); ?>
<h2 class="dashboard-section-heading">Tổng quan cửa hàng</h2>
<div class="stat-grid">
    <?php $__currentLoopData = $cards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="stat-card"><div class="label"><?php echo e($label); ?></div><div class="value"><?php echo e($value); ?></div></div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<div class="dashboard-columns">
    <section class="chart-wrap"><h3>Doanh thu 7 ngày gần nhất</h3><canvas id="revenueChart" height="145" role="img" aria-label="Biểu đồ doanh thu 7 ngày"></canvas></section>
    <section class="card"><h3>Đơn hàng theo trạng thái</h3>
        <?php $__currentLoopData = $orderCounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $count): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><p class="summary-line"><span><?php echo e($label); ?></span><strong><?php echo e($count); ?></strong></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </section>
</div>

<h2 class="dashboard-section-heading">Truy cập cửa hàng</h2>
<div class="stat-grid">
    <?php $__currentLoopData = ['Xem hôm nay' => $viewCounts->today, 'Xem tuần này' => $viewCounts->week, 'Xem tháng này' => $viewCounts->month,
        'Phiên tháng này' => $audience->visits, 'Trình duyệt ước tính' => $audience->visitors,
        'Trình duyệt guest' => $audience->guests, 'Tài khoản đã truy cập' => $audience->customers]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="stat-card"><div class="label"><?php echo e($label); ?></div><div class="value"><?php echo e($value ?? 0); ?></div></div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<div class="dashboard-columns">
    <section class="chart-wrap"><h3>Lượt xem 7 ngày gần nhất</h3><canvas id="visitorChart" height="145" role="img" aria-label="Biểu đồ lượt xem 7 ngày"></canvas></section>
    <section class="card">
        <h3>Trang phổ biến tháng này</h3>
        <?php $__empty_1 = true; $__currentLoopData = $pages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><p class="summary-line"><span><?php echo e($page->path); ?></span><strong><?php echo e($page->total); ?></strong></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><p>Chưa có lượt xem.</p><?php endif; ?>
        <h3>Sản phẩm được xem nhiều</h3>
        <?php $__empty_1 = true; $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><p class="summary-line"><span><?php echo e($product->name); ?></span><strong><?php echo e($product->total); ?></strong></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><p>Chưa có lượt xem sản phẩm.</p><?php endif; ?>
    </section>
</div>
<div class="card">
    <h3>Đơn hàng gần đây</h3>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Đơn hàng gần đây"><table><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Tổng tiền</th><th>Trạng thái</th><th>Ngày</th><th></th></tr></thead><tbody>
        <?php $__currentLoopData = $recentOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr><td><?php echo e($order->order_code); ?></td><td><?php echo e($order->full_name); ?></td><td><?php echo e(number_format($order->total_price)); ?>₫</td>
                <td><span class="badge badge-<?php echo e($order->status_color); ?>"><?php echo e($order->status_label); ?></span></td><td><?php echo e($order->created_at->format('d/m/Y')); ?></td>
                <td><a href="<?php echo e(route('admin.orders.show', $order)); ?>" class="btn btn-sm btn-primary">Xem</a></td></tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody></table></div>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (!window.Chart) return;
    const labels = <?php echo json_encode($labels, 15, 512) ?>;
    const series = [
        ['revenueChart', 'Doanh thu (₫)', <?php echo json_encode($revenueData, 15, 512) ?>],
        ['visitorChart', 'Lượt xem', <?php echo json_encode($visitTrend, 15, 512) ?>],
    ];
    for (const [id, label, data] of series) {
        new window.Chart(document.getElementById(id), {
            type:'line', data:{labels, datasets:[{label, data, borderColor:'#d93552', tension:.25}]},
            options:{responsive:true, animation: !window.matchMedia('(prefers-reduced-motion: reduce)').matches, scales:{y:{beginAtZero:true}}}
        });
    }
});
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/dashboard.blade.php ENDPATH**/ ?>