<?php
require __DIR__.'/../../vendor/autoload.php';$app=require __DIR__.'/../../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Category,Brand,Product,User};
use Illuminate\Support\Facades\DB;
if(DB::connection()->getDatabaseName()!=='sneakershop_qa_acceptance_20261121'||(int)DB::connection()->getConfig('port')!==3307)throw new RuntimeException('QA only');
$id=bin2hex(random_bytes(4));$term="QA sort $id";
$cat=Category::firstOrFail();$brand=Brand::firstOrFail();$u=User::where('email','a@qa.example')->firstOrFail();
$result=['term'=>$term,'products'=>[]];
foreach(['Zulu'=>[700000,300000,1,0,0],'Beta'=>[600000,null,1,1,2],'Alpha'=>[1000000,500000,1,0,1],'Hidden'=>[111111,null,0,1,0]] as $label=>$row){
 [$price,$sale,$visible,$featured,$count]=$row;
 $p=Product::create(['name'=>"$term $label",'slug'=>"qa-sort-$id-".strtolower($label),'category_id'=>$cat->id,'brand_id'=>$brand->id,'price'=>$price,'sale_price'=>$sale,'status'=>$visible,'featured'=>$featured,'thumbnail'=>'images/product-placeholder.svg']);
 $p->created_at=now()->addMinutes(count($result['products']));$p->save();
 $v=$p->variants()->create(['sku'=>"QA-SORT-$id-$label",'size'=>'42','color_name'=>'Black','color_code'=>'#000000','price'=>$price,'sale_price'=>$sale,'stock'=>5,'status'=>true]);
 for($i=0;$i<$count;$i++){
  $o=$u->orders()->create(['order_code'=>"QASORT-$id-$label-$i",'full_name'=>'QA sort','email'=>$u->email,'phone'=>'0900000001','address'=>'QA fixture','shipping_fee'=>0,'total_price'=>$p->final_price,'status'=>'completed','payment_method'=>'cod']);
  $o->items()->create(['product_id'=>$p->id,'product_variant_id'=>$v->id,'variant_sku'=>$v->sku,'variant_size'=>'42','variant_color_name'=>'Black','product_name'=>$p->name,'product_price'=>$p->final_price,'quantity'=>1]);
 }
 $result['products'][$label]=['id'=>$p->id,'slug'=>$p->slug];
}
echo json_encode($result);
