<?php $__env->startSection('title', 'Khách hàng thân thiết'); ?>
<?php $__env->startSection('content'); ?>
<div class="card">
    <h3>Cấu hình cấp</h3>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Cấp độ và khách hàng thân thiết"><table><thead><tr><th>Cấp</th><th>Ưu tiên</th><th>Đơn</th><th>Chi tiêu</th><th></th></tr></thead><tbody>
        <?php $__currentLoopData = $tiers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tier): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><td><?php echo e($tier->name); ?></td><td><?php echo e($tier->priority); ?></td><td><?php echo e($tier->min_orders); ?></td><td><?php echo e(number_format($tier->min_spend)); ?>₫</td><td><a href="<?php echo e(route('admin.loyalty.index', ['edit' => $tier->id])); ?>">Sửa</a></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody></table></div>
    <?php if($errors->any()): ?><ul role="alert"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($error); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul><?php endif; ?>
    <form method="POST" action="<?php echo e(route('admin.loyalty.save', $editing->exists ? $editing : [])); ?>" class="manage-form">
        <?php echo csrf_field(); ?>
        <label>Tên cấp <input class="form-control" name="name" maxlength="60" required value="<?php echo e(old('name', $editing->name)); ?>"></label>
        <label>Thứ tự ưu tiên <input class="form-control" name="priority" type="number" min="0" required value="<?php echo e(old('priority', $editing->priority)); ?>"></label>
        <label>Đơn hoàn thành tối thiểu <input class="form-control" name="min_orders" type="number" min="0" required value="<?php echo e(old('min_orders', $editing->min_orders ?? 0)); ?>"></label>
        <label>Chi tiêu tối thiểu <input class="form-control" name="min_spend" type="number" min="0" required value="<?php echo e(old('min_spend', $editing->min_spend ?? 0)); ?>"></label>
        <?php echo $__env->make('admin.benefits.value', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="order-actions"><button class="btn btn-primary">Lưu cấp</button><?php if($editing->exists): ?><a class="btn btn-secondary" href="<?php echo e(route('admin.loyalty.index')); ?>">Tạo cấp khác</a><?php endif; ?></div>
    </form>
</div>
<div class="card">
    <h3>Khách theo cấp</h3>
    <form class="order-actions"><select class="form-control" name="tier" aria-label="Cấp"><option value="">Tất cả</option>
        <?php $__currentLoopData = collect(['Thành viên'])->merge($tiers->pluck('name'))->unique(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($name); ?>" <?php if(request('tier') === $name): echo 'selected'; endif; ?>><?php echo e($name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select><button class="btn btn-primary">Lọc</button></form>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Cấp độ và khách hàng thân thiết"><table><thead><tr><th>Khách</th><th>Cấp</th><th>Đơn hoàn thành</th><th>Chi tiêu đủ điều kiện</th></tr></thead><tbody>
        <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><td><a href="<?php echo e(route('admin.users.show', $customer->id)); ?>"><?php echo e($customer->name); ?></a></td><td><?php echo e($customer->tier_name ?? 'Thành viên'); ?></td><td><?php echo e($customer->order_count ?? 0); ?></td><td><?php echo e(number_format($customer->spend ?? 0)); ?>₫</td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody></table></div><?php echo e($customers->links()); ?>

</div>
<div class="card"><h3>Lịch sử thay đổi cấp do hoàn thành đơn</h3>
    <?php $__currentLoopData = $history; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><p><?php echo e($event->name); ?> · <?php echo e($event->tier_before); ?> → <?php echo e($event->tier_after); ?> · <?php echo e($event->created_at); ?></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php echo e($history->links()); ?>

</div>
<div class="card"><h3>Lịch sử dùng quyền lợi</h3>
    <?php $__currentLoopData = $used; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><p><a href="<?php echo e(route('admin.orders.show', $order)); ?>"><?php echo e($order->order_code); ?></a> · <?php echo e($order->user?->name); ?> · <?php echo e($order->pricing_snapshot['name']); ?> · giảm <?php echo e(number_format($order->discount_total)); ?>₫</p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php echo e($used->links()); ?>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/benefits/loyalty.blade.php ENDPATH**/ ?>