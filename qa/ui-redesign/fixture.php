<?php

declare(strict_types=1);

use App\Models\CartItem;
use App\Models\LoyaltyTier;
use App\Models\Order;
use App\Models\Product;
use App\Models\SupportConversation;
use App\Models\User;
use App\Services\CacheService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../upgrade/verify.php';

if ($connection->getDatabaseName() !== 'sneakershop_upgrade_http') {
    throw new RuntimeException('This fixture requires the isolated HTTP QA schema.');
}

$catalog = Product::active()->with(['brand', 'category', 'images', 'variants' => fn ($q) => $q->sellable()])
    ->whereHas('variants', fn ($q) => $q->sellable())->get();
$product = $catalog->first(fn ($entry) => is_file(public_path('storage/'.$entry->thumbnail)))
    ?? $catalog->firstOrFail();
$variant = $product->variants->first();
$tier = LoyaltyTier::firstOrCreate(['priority' => 900], [
    'name' => 'Cấp cấu hình QA', 'min_orders' => 9, 'min_spend' => 1000000, 'active' => false,
]);
if (is_file(public_path('storage/'.$product->thumbnail))) {
    $product->images()->firstOrCreate(['image' => $product->thumbnail], ['sort_order' => 0]);
    Cache::forget(CacheService::productDetailKey($product->slug));
}
$owner = User::firstOrCreate(['email' => 'ui-audit-customer@example.test'], [
    'name' => 'Khách hàng kiểm thử giao diện', 'password' => 'QA-ui-audit-2026',
    'phone' => '0912345678',
]);
$admin = User::firstOrCreate(['email' => 'ui-audit-admin@example.test'], [
    'name' => 'Quản trị kiểm thử giao diện', 'password' => 'QA-ui-audit-2026', 'is_admin' => true,
]);
$empty = User::firstOrCreate(['email' => 'ui-audit-empty@example.test'], [
    'name' => 'Khách hàng mới', 'password' => 'QA-ui-audit-2026',
]);
$owner->wishlists()->firstOrCreate(['product_id' => $product->id]);
CartItem::firstOrCreate(['user_id' => $owner->id, 'product_id' => $product->id, 'product_variant_id' => $variant->id], ['quantity' => 1]);
$states = [];
foreach (['pending','confirmed','processing','shipping','delivered','completed','cancelled'] as $status) {
    $order = Order::firstOrCreate(['order_code' => 'UI-QA-'.strtoupper($status)], [
        'status' => $status, 'user_id' => $owner->id, 'payment_method' => 'cod',
        'full_name' => $owner->name, 'email' => $owner->email, 'phone' => $owner->phone,
        'address' => 'Địa chỉ QA, phường có tên dài, Thành phố Hồ Chí Minh',
        'shipping_fee' => 0, 'total_price' => $variant->final_price,
    ]);
    $times = match ($status) {
        'delivered' => ['shop_delivered_at' => now(), 'shop_delivered_by' => $admin->id],
        'completed' => ['shop_delivered_at' => now()->subHours(3), 'shop_delivered_by' => $admin->id,
            'customer_received_at' => now()->subHours(2), 'customer_received_by' => $owner->id, 'completed_at' => now()->subHours(2)],
        'cancelled' => ['cancelled_at' => now(), 'cancelled_by' => $owner->id, 'cancellation_reason' => 'Đổi kế hoạch nhận hàng.'],
        default => [],
    };
    $order->forceFill($times)->save();
    $order->items()->firstOrCreate(['product_variant_id' => $variant->id], [
        'product_id' => $product->id, 'product_name' => $product->name, 'variant_sku' => $variant->sku,
        'variant_size' => $variant->size, 'variant_color_name' => $variant->color_name, 'product_price' => $variant->final_price, 'quantity' => 1,
    ]);
    $states[$status] = $order->id;
}
$conversation = SupportConversation::firstOrCreate(['code' => 'f2f82c8e-db4a-4d22-93c1-5266ffbca61a'], ['user_id' => $owner->id]);
$conversation->messages()->firstOrCreate(['body' => 'Cửa hàng có thể tư vấn cách chọn kích cỡ phù hợp không?'], ['role' => 'customer', 'sender_id' => $owner->id]);
$conversation->messages()->firstOrCreate(['body' => 'Bạn có thể xem kích cỡ còn bán tại trang chi tiết từng đôi giày.'], ['role' => 'admin', 'sender_id' => $admin->id]);
file_put_contents(__DIR__.'/fixtures.json', json_encode([
    'product' => $product->slug, 'productId' => $product->id, 'category' => $product->category->slug,
    'categoryId' => $product->category_id, 'brand' => $product->brand->slug, 'brandId' => $product->brand_id, 'orders' => $states,
    'owner' => $owner->id, 'conversation' => $conversation->code,
    'promotion' => DB::table('promotions')->value('id'), 'tier' => $tier->id,
], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
