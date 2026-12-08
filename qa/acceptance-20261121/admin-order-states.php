<?php
require __DIR__.'/../../vendor/autoload.php';$app=require __DIR__.'/../../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Order;
use Illuminate\Support\Facades\DB;
if(DB::connection()->getDatabaseName()!=='sneakershop_qa_acceptance_20261121'||(int)DB::connection()->getConfig('port')!==3307)throw new RuntimeException('QA only');
$cases=[];
foreach(['pending','processing','completed','cancelled'] as $status){
 $o=Order::where('status',$status)->where('email','like','%@qa.example')->whereHas('items')->latest('id')->firstOrFail();
 $first=$o->items()->firstOrFail();
 $cases[]=['state'=>$status,'id'=>$o->id,'total'=>(int)$o->total_price,'code'=>$o->order_code,'sku'=>$first->variant_sku,'size'=>$first->variant_size,'color'=>$first->variant_color_name,'address'=>$o->address,'recipient'=>$o->full_name];
}
echo json_encode($cases);
