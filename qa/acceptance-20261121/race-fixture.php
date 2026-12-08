<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.connections.mysql.database') !== 'sneakershop_qa_acceptance_20261121' || (int) config('database.connections.mysql.port') !== 3307) throw new RuntimeException('QA only');
use App\Models\{User,Category,Brand,Product,ProductVariant,CartItem,Order};
use Illuminate\Support\Facades\DB;
if ($argv[1]==='connections') {
    echo json_encode(DB::select("SELECT ID, DB, COMMAND, STATE FROM information_schema.PROCESSLIST WHERE DB = 'sneakershop_qa_acceptance_20261121' AND COMMAND = 'Query'")); exit;
}
if ($argv[1]==='hold') {
    DB::beginTransaction();
    if ($argv[2]==='cancel') Order::whereKey((int)$argv[3])->lockForUpdate()->firstOrFail();
    else ProductVariant::whereKey((int)$argv[3])->lockForUpdate()->firstOrFail();
    file_put_contents(__DIR__.'/lock-ready.json',json_encode(DB::selectOne('SELECT CONNECTION_ID() AS id')));
    usleep(5000000);
    DB::commit(); exit;
}
$a=User::where('email','a@qa.example')->firstOrFail();
$b=User::where('email','b@qa.example')->firstOrFail();
if ($argv[1]==='status') {
    $p=Product::findOrFail((int)$argv[2]);
    echo json_encode(['stock'=>$p->variants()->first()->stock,'orders'=>DB::table('order_items')->where('product_id',$p->id)->count(),'states'=>Order::whereIn('id', DB::table('order_items')->where('product_id',$p->id)->pluck('order_id'))->pluck('status')->all(),'order_ids'=>DB::table('order_items')->where('product_id',$p->id)->pluck('order_id')->all()]); exit;
}
CartItem::whereIn('user_id',[$a->id,$b->id])->delete();
$p=Product::create(['category_id'=>Category::first()->id,'brand_id'=>Brand::first()->id,'name'=>'QA race '.$argv[1],'slug'=>uniqid('race-'),'price'=>900000,'status'=>true]);
$v=$p->variants()->create(['sku'=>uniqid('race-'),'price'=>499999,'size'=>'42','color_name'=>'Black','stock'=>$argv[1]==='last'?1:5,'status'=>true]);
CartItem::create(['user_id'=>$a->id,'product_id'=>$p->id,'product_variant_id'=>$v->id,'quantity'=>1]);
if ($argv[1]==='last') CartItem::create(['user_id'=>$b->id,'product_id'=>$p->id,'product_variant_id'=>$v->id,'quantity'=>1]);
$out=['product_id'=>$p->id,'variant_id'=>$v->id,'stock_before'=>$v->stock];
if ($argv[1]==='cancel') {
    $order=app(App\Services\OrderService::class)->createFromCart($a,['full_name'=>'QA race','email'=>$a->email,'phone'=>'0912345678','address'=>'QA']);
    $out['order_id']=$order->id; $out['stock_before']=$v->fresh()->stock;
}
echo json_encode($out);
