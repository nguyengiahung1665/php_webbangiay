<?php

$runtime = getenv('SNEAKER_FINAL_RUNTIME');
if (! $runtime || getenv('DB_DATABASE') !== 'sneakershop_upgrade_regression_retry'
    || getenv('DB_HOST') !== '127.0.0.1' || (int) getenv('DB_PORT') !== 3307) {
    exit(1);
}

$app = require $runtime.'/bootstrap-qa.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$category = App\Models\Category::firstOrCreate(['slug' => 'qa-prompt-category'], ['name' => 'QA Prompt Fixtures', 'status' => true]);
$brand = App\Models\Brand::firstOrCreate(['slug' => 'qa-prompt-brand'], ['name' => 'QA Prompt Brand', 'status' => true]);

for ($i = 1; $i <= 105; $i++) {
    $product = App\Models\Product::firstOrCreate(['slug' => 'qa-prompt-fixture-'.$i], [
        'name' => 'QA Public Catalog '.$i, 'category_id' => $category->id, 'brand_id' => $brand->id,
        'price' => 550000, 'status' => true,
    ]);
    $product->variants()->firstOrCreate(['sku' => 'QA-PROMPT-SKU-'.$i], [
        'size' => '42', 'color_name' => 'Black', 'stock' => 5, 'price' => 550000, 'status' => true,
    ]);
}
echo "105 public synthetic products for the provider mock.\n";
