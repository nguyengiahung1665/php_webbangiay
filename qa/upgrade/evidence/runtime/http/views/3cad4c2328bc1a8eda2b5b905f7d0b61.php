<?php $__env->startSection('title', 'Chat với cửa hàng'); ?>
<?php $__env->startSection('content'); ?>
<div class="container page-shell support-inbox">
    <h1 class="page-title">Chat với cửa hàng</h1>
    <p class="page-subtitle">Cửa hàng sẽ phản hồi tại đây khi có nhân viên hỗ trợ.</p>
    <div class="support-inbox-list">
    <?php $__currentLoopData = $conversations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $conversation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <p><a href="<?php echo e(route('support.show', $conversation->code)); ?>">Hội thoại <?php echo e($conversation->code); ?></a>
        · <?php echo e($conversation->updated_at->format('d/m/Y H:i')); ?>

        <?php if($conversation->last_admin_message_id > $conversation->customer_read_message_id): ?> · Tin mới <?php endif; ?></p>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <?php echo e($conversations->links('partials.pagination')); ?>

    <form class="panel support-composer" method="POST" data-submit-lock="Đang gửi…" action="<?php echo e(route('support.start')); ?>">
        <?php echo csrf_field(); ?>
        <label for="support-message">Nội dung yêu cầu</label>
        <textarea id="support-message" class="form-control" name="message" required maxlength="1500"><?php echo e(old('message')); ?></textarea>
        <?php $__errorArgs = ['message'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error" role="alert"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <p class="support-policy">Quản trị viên được đọc hội thoại. Thời gian lưu tối đa 90 ngày kể từ hoạt động cuối.</p>
        <button type="submit" class="btn btn-primary">Gửi cho cửa hàng</button>
        <button hidden type="button" id="restore-ai-draft" class="btn btn-secondary">Chép câu hỏi AI vào bản nháp</button>
    </form>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>
const draftButton = document.getElementById('restore-ai-draft');
const draft = sessionStorage.getItem('support-ai-draft');
if (draft) {
    draftButton.hidden = false;
    draftButton.addEventListener('click', () => {
        document.getElementById('support-message').value = draft;
        sessionStorage.removeItem('support-ai-draft');
        draftButton.hidden = true;
    });
}
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/support/inbox.blade.php ENDPATH**/ ?>