<?php $__env->startSection('title', 'Hội thoại hỗ trợ'); ?>
<?php $__env->startSection('content'); ?>
<?php $prefix = $asAdmin ? 'admin.support.' : 'support.'; ?>
<div class="<?php echo e($asAdmin ? 'card' : 'container page-shell'); ?> support-thread">
    <a href="<?php echo e(route($prefix.'inbox')); ?>">← Hội thoại</a>
    <?php if($asAdmin): ?>
        <h2 class="support-thread-title">Hội thoại <?php echo e($conversation->code); ?></h2>
    <?php else: ?>
        <h1 class="page-title support-thread-title">Hội thoại <?php echo e($conversation->code); ?></h1>
    <?php endif; ?>
    <?php if($asAdmin): ?><p><?php echo e($conversation->user?->name ?? 'Khách vãng lai'); ?> <?php echo e($conversation->user?->email); ?></p><?php endif; ?>
    <p id="support-status" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['badge', 'badge-green' => $conversation->resolved_at, 'badge-yellow' => !$conversation->resolved_at]); ?>" role="status"><?php echo e($conversation->resolved_at ? 'Đã giải quyết' : 'Đang chờ hỗ trợ'); ?></p>
    <ol id="support-messages" class="support-messages" aria-label="Tin nhắn trong hội thoại" aria-live="polite" tabindex="0">
        <?php $__currentLoopData = $messages->getCollection()->reverse(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $message): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li class="<?php echo \Illuminate\Support\Arr::toCssClasses(['is-shop' => $message->role === 'admin']); ?>" data-id="<?php echo e($message->id); ?>"><strong><?php echo e($message->role === 'admin' ? 'Cửa hàng' : 'Khách'); ?></strong> <small><?php echo e($message->created_at->format('d/m/Y H:i')); ?></small><p><?php echo e($message->body); ?></p></li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ol>
    <?php echo e($messages->links('partials.pagination')); ?>

    <div class="order-actions">
        <form method="POST" action="<?php echo e(route($prefix.'read', $conversation->code)); ?>"><?php echo csrf_field(); ?><button class="btn btn-secondary btn-sm">Đánh dấu đã đọc</button></form>
        <?php if($asAdmin && !$conversation->resolved_at): ?><form method="POST" action="<?php echo e(route('admin.support.resolve', $conversation->code)); ?>"><?php echo csrf_field(); ?><button class="btn btn-secondary btn-sm">Đánh dấu đã giải quyết</button></form><?php endif; ?>
    </div>
    <form class="support-composer" method="POST" data-submit-lock="Đang gửi…" action="<?php echo e(route($prefix.'reply', $conversation->code)); ?>">
        <?php echo csrf_field(); ?>
        <label for="support-message">Tin nhắn</label>
        <textarea id="support-message" name="message" class="form-control" required maxlength="1500"><?php echo e(old('message')); ?></textarea>
        <?php $__errorArgs = ['message'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error" role="alert"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <button type="submit" class="btn btn-primary" style="margin-top:12px">Gửi</button>
    </form>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<?php if($messages->currentPage() === 1): ?>
<script>
const supportList = document.getElementById('support-messages');
supportList.scrollTop = supportList.scrollHeight;
let supportCursor = Number(supportList.lastElementChild?.dataset.id || 0);
async function refreshSupport() {
    if (!document.hidden) {
        try {
            const response = await fetch(<?php echo json_encode(route($prefix.'poll', $conversation->code), 512) ?> + '?after=' + supportCursor, {headers:{Accept:'application/json'}});
            if (response.ok) {
                const data = await response.json();
                const status = document.getElementById('support-status');
                const label = data.resolved ? 'Đã giải quyết' : 'Đang chờ hỗ trợ';
                if (status.textContent !== label) status.textContent = label;
                status.classList.toggle('badge-green', data.resolved);
                status.classList.toggle('badge-yellow', !data.resolved);
                for (const message of data.messages) {
                    const atEnd = supportList.scrollHeight - supportList.scrollTop - supportList.clientHeight < 30;
                    const row = document.createElement('li');
                    row.classList.toggle('is-shop', message.role === 'admin');
                    const author = document.createElement('strong');
                    const body = document.createElement('p');
                    author.textContent = (message.role === 'admin' ? 'Cửa hàng' : 'Khách') + ' · ' + new Date(message.created_at).toLocaleString('vi-VN');
                    body.textContent = message.body;
                    row.append(author, body);
                    supportList.append(row);
                    supportCursor = message.id;
                    if (supportList.children.length > 100) supportList.firstElementChild.remove();
                    if (atEnd) supportList.scrollTop = supportList.scrollHeight;
                }
            }
        } catch { /* Thử lại sau khi kết nối trở lại. */ }
    }
    setTimeout(refreshSupport, 5000);
}
setTimeout(refreshSupport, 5000);
</script>
<?php endif; ?>
<?php $__env->stopPush(); ?>

<?php echo $__env->make($asAdmin ? 'admin.layouts.admin' : 'layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/support/show.blade.php ENDPATH**/ ?>