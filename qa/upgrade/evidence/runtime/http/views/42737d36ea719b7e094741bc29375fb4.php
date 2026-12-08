<?php $__env->startSection('title', 'Hỗ trợ'); ?>
<?php $__env->startSection('content'); ?>
<div class="container page-shell">
    <h1 class="page-title">Hỗ trợ</h1>
    <div class="support-options">
        <section class="support-option"><h2>Chat với cửa hàng</h2><p>Gửi yêu cầu và theo dõi phản hồi của nhân viên.</p><a href="<?php echo e(route('support.inbox')); ?>" class="btn btn-primary">Chat với cửa hàng</a></section>
        <section class="support-option"><h2>Trợ lý AI</h2><p>Hỏi về sản phẩm, cách đặt hàng và thanh toán.</p><a href="<?php echo e(route('support.index', ['mode' => 'ai'])); ?>" class="btn btn-secondary" data-ai-launch>Hỏi trợ lý AI</a></section>
    </div>
    <p class="support-policy">Cửa hàng lưu hội thoại trong <?php echo e(\App\Services\SupportService::RETENTION_DAYS); ?> ngày kể từ hoạt động cuối. Quản trị viên có quyền đọc để xử lý yêu cầu. Thống kê AI lưu loại câu hỏi, thời điểm và kết quả. Vui lòng tránh gửi mật khẩu, mã xác minh và thông tin thanh toán.</p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/support/index.blade.php ENDPATH**/ ?>