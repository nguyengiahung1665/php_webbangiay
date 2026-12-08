<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{User,Category,Brand,Product,Order};
use Illuminate\Support\Facades\DB;
$connection=DB::connection();
if ($connection->getDatabaseName() !== 'sneakershop_qa_acceptance_20261121' || (int)$connection->getConfig('port') !== 3307 || !str_contains(strtolower(DB::selectOne('SELECT @@datadir AS dir')->dir),'qa\\mysql-data')) throw new RuntimeException('QA only');
if ($argv[1] === 'snapshot') {
    $p=Product::withTrashed()->where('slug',$argv[2])->firstOrFail();
    $v=$p->variants()->withTrashed()->firstOrFail();
    $orders=Order::whereHas('items',fn($q)=>$q->where('product_id',$p->id))->with('items')->get();
    echo json_encode(['parent'=>(int)$p->price,'sku_price'=>(int)$v->price,'stock'=>$v->stock,'orders'=>$orders->count(),'items'=>$orders->flatMap(fn($o)=>$o->items->map(fn($i)=>['order_id'=>$o->id,'code'=>$o->order_code,'status'=>$o->status,'name'=>$i->product_name,'sku'=>$i->variant_sku,'size'=>$i->variant_size,'color'=>$i->variant_color_name,'quantity'=>$i->quantity,'price'=>(int)$i->product_price,'ship'=>(int)$o->shipping_fee,'total'=>(int)$o->total_price]))]);
    exit;
}
$key=bin2hex(random_bytes(5));
$email="price-$key@qa.example";
User::create(['name'=>'QA SKU price','email'=>$email,'password'=>$argv[2],'phone'=>'0900000001']);
$c=Category::firstOrFail();
$b=Brand::firstOrFail();
$p=Product::create(['name'=>'QA SKU price '.$key,'slug'=>'qa-price-'.$key,'category_id'=>$c->id,'brand_id'=>$b->id,'price'=>500000,'status'=>true,'thumbnail'=>'images/product-placeholder.svg']);
$v=$p->variants()->create(['sku'=>'PRICE-'.$key,'size'=>'42','color_name'=>'Black','color_code'=>'#000000','price'=>650000,'stock'=>5,'status'=>true]);
echo json_encode(['email'=>$email,'slug'=>$p->slug,'sku'=>$v->sku]);
