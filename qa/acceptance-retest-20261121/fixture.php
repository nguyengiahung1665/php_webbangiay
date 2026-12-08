<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (DB::connection()->getDatabaseName() !== 'sneakershop_qa_retest_20261121_web' || (int) DB::connection()->getConfig('port') !== 3307) {
    throw new RuntimeException('Expected the dedicated retest database on port 3307.');
}

$run = bin2hex(random_bytes(4));
$password = getenv('SNEAKERSHOP_RETEST_PASSWORD') ?: throw new RuntimeException('Missing fixture password.');
$result = DB::transaction(function () use ($run, $password) {
    foreach (['admin', 'buyer', 'other'] as $role) {
        $users[$role] = User::create(['name' => "QA $role", 'email' => "$role-$run@qa.example", 'password' => $password, 'is_admin' => $role === 'admin']);
    }

    foreach (['web', 'api', 'hidden'] as $case) {
        $slug = "qa-$case-$run";
        $name = "QA $case $run";
        $category = Category::create(['slug' => $slug, 'name' => $name, 'status' => true]);
        $brand = Brand::create(['slug' => $slug, 'name' => $name, 'status' => true]);
        $product = Product::create([
            'name' => $name, 'slug' => $slug, 'category_id' => $category->id, 'brand_id' => $brand->id,
            'price' => 900000, 'status' => $case !== 'hidden', 'featured' => true,
            'thumbnail' => 'products/nike-air-force-1-low.jpg',
        ]);
        $variant = $product->variants()->create(['sku' => "QA-$case-$run", 'price' => 900000, 'stock' => 6, 'status' => true, 'size' => '42', 'color_name' => 'Black']);

        if ($case === 'hidden') {
            $products[$case] = ['slug' => $slug];
            continue;
        }

        $order = $users['buyer']->orders()->create([
            'order_code' => "QA-$case-$run", 'full_name' => 'QA Receiver', 'email' => $users['buyer']->email,
            'phone' => '0912345678', 'address' => 'QA fixture address', 'shipping_fee' => 0, 'total_price' => 900000,
            'status' => $case === 'api' ? 'pending' : 'completed', 'payment_method' => 'cod',
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'product_variant_id' => $variant->id, 'variant_sku' => $variant->sku,
            'variant_size' => $variant->size, 'variant_color_name' => $variant->color_name,
            'product_name' => $product->name, 'product_price' => 900000, 'quantity' => 1,
        ]);
        $products[$case] = ['id' => $product->id, 'variant' => $variant->id, 'slug' => $slug, 'order' => $order->id, 'sku' => $variant->sku];
    }

    return [
        'products' => $products,
        'admin' => $users['admin']->email,
        'buyer' => $users['buyer']->email,
        'buyerToken' => $users['buyer']->createToken('acceptance-retest')->plainTextToken,
        'otherToken' => $users['other']->createToken('acceptance-retest')->plainTextToken,
    ];
});

App\Services\CacheService::forgetProduct();
echo json_encode($result, JSON_THROW_ON_ERROR);
