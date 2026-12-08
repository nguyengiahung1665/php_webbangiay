<?php $__env->startSection('title', 'Hỗ trợ khách hàng'); ?>
<?php $__env->startSection('content'); ?>
<div class="card">
    <form method="GET" class="order-actions support-admin-filters">
        <input class="form-control" name="q" maxlength="100" value="<?php echo e(request('q')); ?>" placeholder="Mã hội thoại hoặc email" aria-label="Tìm hội thoại">
        <select class="form-control" name="status" aria-label="Trạng thái">
            <?php $__currentLoopData = ['' => 'Tất cả', 'unread' => 'Chưa đọc', 'open' => 'Chưa xử lý', 'resolved' => 'Đã giải quyết']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($status); ?>" <?php if(request('status', '') === $status): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <button class="btn btn-primary">Tìm</button>
    </form>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách hỗ trợ"><table><thead><tr><th>Mã</th><th>Khách</th><th>Cập nhật</th><th>Trạng thái</th></tr></thead><tbody>
        <?php $__empty_1 = true; $__currentLoopData = $conversations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $conversation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr><td><a href="<?php echo e(route('admin.support.show', $conversation->code)); ?>"><?php echo e($conversation->code); ?></a></td>
                <td><?php echo e($conversation->user?->name ?? 'Khách vãng lai'); ?></td>
                <td><?php echo e($conversation->updated_at->format('d/m/Y H:i')); ?></td>
                <td><?php echo e($conversation->resolved_at ? 'Đã giải quyết' : 'Chờ xử lý'); ?> <?php if($conversation->last_customer_message_id > $conversation->admin_read_message_id): ?> · Chưa đọc <?php endif; ?></td></tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="4" class="table-empty">Không có hội thoại phù hợp.</td></tr><?php endif; ?>
    </tbody></table></div><?php echo e($conversations->links('partials.pagination')); ?>

</div>
<div class="card">
    <h3>Câu hỏi gửi đến trợ lý AI</h3>
    <?php $__currentLoopData = $topics; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $topic): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><p><?php echo e($topic->topic); ?> · <?php echo e($topic->result); ?> · <?php echo e($topic->total); ?> lượt</p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Câu hỏi gửi đến trợ lý AI"><table><thead><tr><th>Chủ đề</th><th>Kết quả</th><th>Thời điểm</th></tr></thead><tbody>
        <?php $__empty_1 = true; $__currentLoopData = $questions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $question): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><?php echo e($question->topic); ?></td><td><?php echo e($question->result); ?></td><td><?php echo e($question->created_at); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="3" class="table-empty">Chưa có câu hỏi được thống kê.</td></tr><?php endif; ?></tbody></table></div><?php echo e($questions->links('partials.pagination')); ?>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/support/admin.blade.php ENDPATH**/ ?>