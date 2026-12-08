<?php $__env->startSection('title', 'Nhật ký hoạt động'); ?>
<?php $__env->startSection('content'); ?>
<div class="card">
    <nav class="order-actions"><a class="btn btn-secondary" href="<?php echo e(route('admin.journal')); ?>">Thay đổi quan trọng</a><a class="btn btn-secondary" href="<?php echo e(route('admin.journal', ['tab'=>'customer'])); ?>">Hoạt động khách hàng</a></nav>
    <form method="GET" class="manage-form">
        <input type="hidden" name="tab" value="<?php echo e($tab); ?>">
        <label>Mã tác nhân <input class="form-control" name="actor" type="number" min="1" value="<?php echo e(request('actor')); ?>"></label>
        <label>Sự kiện <select class="form-control" name="action"><option value="">Tất cả</option><?php $__currentLoopData = $actions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if(request('action') === $action): echo 'selected'; endif; ?>><?php echo e($action); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
        <label>Từ ngày <input class="form-control" type="date" name="from" value="<?php echo e(request('from')); ?>"></label>
        <label>Đến ngày <input class="form-control" type="date" name="to" value="<?php echo e(request('to')); ?>"></label>
        <div><button class="btn btn-primary">Lọc</button></div>
    </form>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Nhật ký hoạt động"><table><thead><tr><th>Thời điểm</th><th>Tác nhân</th><th>Sự kiện</th><th>Tài nguyên</th><th>Đối chiếu</th></tr></thead><tbody>
    <?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr><td><?php echo e($row->created_at); ?></td><td><?php echo e($row->actor_name ?? '—'); ?> <?php echo e($row->actor_id ? '#'.$row->actor_id : ''); ?> · <?php echo e($row->actor_role); ?></td>
            <td><?php echo e($row->action); ?></td><td><?php echo e($row->resource_type); ?> <?php echo e($row->resource_id ? '#'.$row->resource_id : ''); ?></td>
            <td><?php echo e($row->request_id); ?> <?php if($row->metadata): ?><details><summary>Thay đổi</summary><p style="white-space:pre-wrap;overflow-wrap:anywhere"><?php echo e($row->metadata); ?></p></details><?php endif; ?></td></tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody></table></div><?php echo e($rows->links()); ?>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/journal.blade.php ENDPATH**/ ?>