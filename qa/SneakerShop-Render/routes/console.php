<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sneakershop:prune', function () {
    $cutoff = now()->subDays(90);
    DB::table('visitor_page_views')->where('created_at', '<', $cutoff)->delete();
    DB::table('visitor_sessions')->where('last_seen_at', '<', $cutoff)->delete();
    DB::table('customer_activity')->where('created_at', '<', $cutoff)->delete();
    DB::table('support_ai_questions')->where('created_at', '<', $cutoff)->delete();
    DB::table('support_conversations')->where('updated_at', '<', $cutoff)->delete();
    $this->info('Đã dọn dữ liệu hỗ trợ và thống kê quá hạn.');
})->purpose('Dọn dữ liệu hỗ trợ và theo dõi quá hạn');

Artisan::command('sneakershop:index-images', function (\App\Services\VisualCatalogIndex $index) {
    if (! \Illuminate\Support\Facades\Schema::hasTable('product_visual_index') || ! extension_loaded('gd')) {
        $this->error('Cần migration chỉ mục và PHP GD.');
        return 1;
    }
    \App\Models\Product::active()->select('id')->chunkById(50, function ($products) use ($index) {
        foreach ($products as $product) {
            DB::transaction(function () use ($index, $product) {
                $locked = \App\Models\Product::whereKey($product->id)->lockForUpdate()->first();
                if ($locked) $index->sync($locked);
            }, 3);
        }
    });
    $this->info('Đã lập chỉ mục '.DB::table('product_visual_index')->count().' ảnh cục bộ.');
    return 0;
})->purpose('Cập nhật chỉ mục tìm sản phẩm theo ảnh');

Artisan::command('sneakershop:expire-transfers', function (\App\Services\OrderStatusService $orders) {
    \App\Models\OrderPayment::whereIn('status', \App\Models\OrderPayment::AWAITING)
        ->where('expires_at', '<=', now())->select('order_id')->chunkById(100, function ($rows) use ($orders) {
            foreach ($rows as $row) {
                $orders->expireTransfer($row->order_id);
            }
        }, column: 'order_id');
    return 0;
})->purpose('Hủy giữ chỗ chuyển khoản quá hạn và trả tồn kho');

Schedule::command('sneakershop:expire-transfers')->everyMinute()->withoutOverlapping();
Schedule::command('sneakershop:prune')->dailyAt('03:30')->withoutOverlapping();
