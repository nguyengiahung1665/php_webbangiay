<?php

declare(strict_types=1);

use App\Models\BankTransferSetting;
use App\Models\LoyaltyTier;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\LoyaltyService;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../upgrade/verify.php';
if ($connection->getDatabaseName() !== 'sneakershop_upgrade_http') throw new RuntimeException('HTTP QA only.');

$run = bin2hex(random_bytes(4));
$roles = [];
foreach (['member', 'buyer', 'cash', 'staff', 'staff2'] as $role) {
    $user = User::create(['name' => match ($role) {
        'member' => 'Hội viên QA', 'buyer' => 'Khách chuyển khoản QA', 'cash' => 'Khách COD QA',
        default => 'Quản trị QA '.$role,
    }, 'email' => "feature-$role-$run@example.test", 'password' => 'Sneaker-QA-2026!', 'phone' => '0912345678',
        'is_admin' => str_starts_with($role, 'staff')]);
    $roles[$role] = $user;
}
$skuProduct = Product::where('slug', 'nike-air-zoom-pegasus-40')->active()->firstOrFail();
$sku = $skuProduct->variants()->sellable()->where('stock', '>=', 3)->firstOrFail();
foreach (['buyer', 'cash'] as $role) {
    app(CartService::class)->add($roles[$role], $skuProduct->id, $sku->id, 1);
}
$tier = LoyaltyTier::updateOrCreate(['priority' => 9998], ['name' => 'VIP Kim cương QA', 'min_orders' => 1, 'min_spend' => 500000,
    'discount_type' => 'percent', 'discount_value' => 3, 'active' => true, 'is_vip' => true]);
$member = $roles['member'];
DB::transaction(function () use ($member, $run) {
    $order = Order::create(['order_code' => 'QA-VIP-'.$run, 'user_id' => $member->id, 'full_name' => $member->name, 'email' => $member->email,
        'phone' => $member->phone, 'address' => 'Hồ sơ kiểm thử', 'total_price' => 800000, 'shipping_fee' => 0, 'status' => 'completed']);
    $order->forceFill(['shop_delivered_at' => now(), 'customer_received_at' => now(), 'completed_at' => now()])->save();
    $order->payment()->create(['expected_amount' => 800000, 'status' => 'paid', 'verified_at' => now()]);
    app(LoyaltyService::class)->recordCompletion($order);
});
BankTransferSetting::findOrFail(1)->update(['enabled' => true, 'bank_name' => 'Ngân hàng mô phỏng QA', 'account_name' => 'SNEAKERSHOP QA',
    'account_number' => '000000001234', 'hold_minutes' => 45, 'vietqr_bin' => '970415']);
file_put_contents(__DIR__.'/fixtures.json', json_encode([
    'run' => $run, 'roles' => array_map(fn ($u) => ['id' => $u->id, 'email' => $u->email], $roles),
    'slug' => $skuProduct->slug, 'image' => 'storage/app/public/'.$skuProduct->thumbnail, 'sku' => $sku->id, 'stock' => $sku->stock,
], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
