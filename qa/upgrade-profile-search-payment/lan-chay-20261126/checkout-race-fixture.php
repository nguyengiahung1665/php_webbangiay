<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;

require __DIR__.'/../../upgrade/verify.php';
if ($connection->getDatabaseName() !== 'sneakershop_upgrade_http') {
    throw new RuntimeException('HTTP QA only.');
}

$run = bin2hex(random_bytes(4));
$shop = Brand::firstOrCreate(['slug' => 'qa-race-brand'], ['name' => 'Nhãn QA', 'status' => true]);
$category = Category::firstOrCreate(['slug' => 'qa-race-category'], ['name' => 'Danh mục QA', 'status' => true]);
$product = Product::create(['name' => 'SKU cuối QA '.$run, 'slug' => 'qa-race-'.$run, 'brand_id' => $shop->id,
    'category_id' => $category->id, 'status' => true, 'price' => 500000]);
$last = $product->variants()->create(['sku' => 'LAST-'.$run, 'stock' => 1, 'price' => 500000, 'status' => true]);
$retry = $product->variants()->create(['sku' => 'RETRY-'.$run, 'stock' => 3, 'price' => 500000, 'status' => true]);
$users = [];
foreach (['cod', 'bank_transfer', 'retry'] as $role) {
    $user = User::create(['name' => 'Race QA '.$role, 'email' => "$role-$run@example.test", 'password' => 'Sneaker-QA-2026!']);
    app(CartService::class)->add($user, $product->id, $role === 'retry' ? $retry->id : $last->id, 1);
    $users[$role] = ['id' => $user->id, 'email' => $user->email];
}
file_put_contents(__DIR__.'/race-fixture.json', json_encode(['users' => $users, 'last' => $last->id, 'retry' => $retry->id], JSON_THROW_ON_ERROR));