<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Product,Category,Brand,User};
use Illuminate\Support\Facades\{DB,Storage};
if(DB::connection()->getDatabaseName()!=='sneakershop_qa_acceptance_20261121'||(int)DB::connection()->getConfig('port')!==3307)throw new RuntimeException('QA only');
if($argv[1]==='reviews'){
    echo json_encode(Product::where('slug',$argv[2])->firstOrFail()->reviews()->get(['rating','comment'])->all());exit;
}
$id=bin2hex(random_bytes(4));
$cat=Category::firstOrFail();$brand=Brand::firstOrFail();
$set=[];
foreach(['web','api'] as $case) {
 $p=Product::create(['name'=>"QA Review $case $id",'slug'=>"qa-review-$case-$id",'description'=>'Fixture mo ta gallery','category_id'=>$cat->id,'brand_id'=>$brand->id,'price'=>600000,'status'=>true,'thumbnail'=>'images/product-placeholder.svg']);
 $v=$p->variants()->create(['sku'=>"QA-REV-$case-$id",'size'=>'42','color_name'=>'Black','color_code'=>'#000000','price'=>600000,'stock'=>5,'status'=>true]);
 foreach(['1440x900-home.png','1440x900-product-image.png'] as $i=>$file){
  $path="qa-acceptance/$id/$i.png";Storage::disk('public')->put($path,file_get_contents(__DIR__.'/evidence/'.$file));
  $p->images()->create(['image'=>$path,'sort_order'=>$i]);
 }
 $user=User::create(['name'=>"QA Review $case",'email'=>"qa-review-$case-$id@qa.example",'password'=>$argv[2],'phone'=>'0900000001']);
 $o=$user->orders()->create(['order_code'=>"QAREV-$case-$id",'full_name'=>'QA Review','email'=>$user->email,'phone'=>'0900000001','address'=>'QA review fixture','shipping_fee'=>0,'total_price'=>600000,'status'=>'completed','payment_method'=>'cod']);
 $o->items()->create(['product_id'=>$p->id,'product_variant_id'=>$v->id,'variant_sku'=>$v->sku,'variant_size'=>$v->size,'variant_color_name'=>$v->color_name,'product_name'=>$p->name,'product_price'=>600000,'quantity'=>1]);
 $set[$case]=['slug'=>$p->slug,'email'=>$user->email];
}
echo json_encode($set);
