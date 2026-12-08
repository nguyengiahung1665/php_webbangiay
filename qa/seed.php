<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.connections.mysql.database') !== 'sneakershop_qa' || (int) config('database.connections.mysql.port') !== 3307) throw new RuntimeException('QA only');
use App\Models\{User,Category,Brand,Product,CartItem,Order};
$users=[];
foreach (['admin','a','b'] as $role) {
    $users[$role]=User::updateOrCreate(['email'=>"$role@qa.example"],['name'=>$role==='a'?'QA <b>Customer A</b>':"QA $role",'password'=>'QA-password-2026','is_admin'=>$role==='admin','phone'=>'0912345678']);
}
$products=[];
// Demo imagery is restricted to the isolated QA catalog.
$tiles=['nike-air-zoom-pegasus-40.jpg','adidas-samba-og.jpg','puma-rs-x.jpg','vans-old-skool.jpg','converse-chuck-70-premium.jpg','nike-metcon-9.jpg'];
for ($i=1;$i<=24;$i++) {
    $category=Category::firstOrCreate(['slug'=>"qa-category-$i"],['name'=>"QA category $i",'status'=>true]);
    $brand=Brand::firstOrCreate(['slug'=>"qa-brand-$i"],['name'=>"QA brand $i",'status'=>true]);
    $p=Product::firstOrCreate(['slug'=>"qa-shoe-$i"],['name'=>sprintf('QA shoe %02d',$i),'category_id'=>$category->id,'brand_id'=>$brand->id,'price'=>900000,'status'=>true,'featured'=>true,'thumbnail'=>'images/product-placeholder.svg']);
    $demoThumbnail='products/'.$tiles[($i-1)%count($tiles)];
    if ((!$p->thumbnail || $p->thumbnail === 'images/product-placeholder.svg')
        && is_file(storage_path('app/public/'.$demoThumbnail))) {
        $p->update(['thumbnail'=>$demoThumbnail]);
    }
    $v=$p->variants()->firstOrCreate(['sku'=>"QA-SKU-$i-42-BLACK"],['size'=>'42','color_name'=>'Black','color_code'=>'#000000','price'=>700000,'sale_price'=>499999,'stock'=>50,'status'=>true]);
    $p->variants()->firstOrCreate(['sku'=>"QA-SKU-$i-43-WHITE"],['size'=>'43','color_name'=>'White','color_code'=>'#FFFFFF','price'=>500000,'stock'=>50,'status'=>true]);
    $products[]=['id'=>$p->id,'variant_id'=>$v->id,'slug'=>$p->slug];
    $order=Order::firstOrCreate(['order_code'=>"QA-SEED-$i"],['user_id'=>$users['a']->id,'full_name'=>$users['a']->name,'email'=>$users['a']->email,'phone'=>'0912345678','address'=>'QA fixture','shipping_fee'=>0,'total_price'=>499999,'status'=>'completed','payment_method'=>'cod']);
    if (!$order->items()->exists()) $order->items()->create(['product_id'=>$p->id,'product_variant_id'=>$v->id,'variant_sku'=>$v->sku,'variant_size'=>$v->size,'variant_color_name'=>$v->color_name,'product_name'=>$p->name,'product_price'=>499999,'quantity'=>1]);
}
$tokens=[];
foreach (['a','b'] as $role) { $users[$role]->tokens()->where('name','qa-acceptance')->delete(); $tokens[$role]=$users[$role]->createToken('qa-acceptance')->plainTextToken; }
$location=json_decode(file_get_contents(resource_path('data/vietnam-addresses.json')),true)[0];
$result=['users'=>array_map(fn($u)=>['id'=>$u->id,'email'=>$u->email],$users),'products'=>$products,'province'=>$location['code'],'ward'=>$location['wards'][0]['code'],'tokens'=>$tokens];
file_put_contents(__DIR__.'/fixture-private.json',json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
unset($result['tokens']);
file_put_contents(__DIR__.'/evidence/fixture.json',json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo "Seeded QA admin/A/B, 24 products, categories, brands and completed order fixtures.\n";
