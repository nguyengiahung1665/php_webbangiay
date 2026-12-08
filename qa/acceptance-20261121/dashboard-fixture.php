<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Order,Product,User};
use Illuminate\Support\Facades\DB;
if(DB::connection()->getDatabaseName()!=='sneakershop_qa_acceptance_20261121'||(int)DB::connection()->getConfig('port')!==3307)throw new RuntimeException('QA only');
if($argv[1]==='setup'){
    $prefix=bin2hex(random_bytes(3));
    $rows=[];
    for($i=0;$i<20;$i++)$rows[]=['name'=>"QA Pagination $i",'email'=>"qa-pages-$prefix-$i@qa.example",'password'=>str_repeat('a',60),'is_admin'=>false,'created_at'=>now()->addSeconds($i),'updated_at'=>now()];
    DB::table('users')->insert($rows);
}
if($argv[1]==='order'){
    $o=Order::with('items')->findOrFail((int)$argv[2]);
    echo json_encode(['code'=>$o->order_code,'status'=>$o->status,'total'=>(int)$o->total_price,'sku'=>$o->items->first()->variant_sku,'size'=>$o->items->first()->variant_size,'color'=>$o->items->first()->variant_color_name,'name'=>$o->items->first()->product_name,'price'=>(int)$o->items->first()->product_price,'quantity'=>$o->items->first()->quantity,'productIsDeleted'=>Product::withTrashed()->find($o->items->first()->product_id)->trashed()]);exit;
}
if($argv[1]==='customer'){
    $u=User::where('email','a@qa.example')->firstOrFail();
    echo json_encode(['codes'=>$u->orders()->pluck('order_code'),'orders'=>$u->orders()->count()]);exit;
}
$days=[];
for($i=6;$i>=0;$i--){$days[]=(int)Order::where('status','completed')->whereDate('created_at',now()->subDays($i))->sum('total_price');}
echo json_encode(['revenue'=>(int)Order::where('status','completed')->sum('total_price'),'orders'=>Order::count(),'pending'=>Order::where('status','pending')->count(),'products'=>Product::count(),'users'=>User::count(),'days'=>$days,'recent'=>Order::latest()->take(5)->pluck('order_code'),'newestUserId'=>User::latest()->value('id')]);
