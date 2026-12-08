<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Order;
use App\Services\CacheService;
use Illuminate\Support\Facades\{Cache,DB};
if(DB::connection()->getDatabaseName()!=='sneakershop_qa_acceptance_20261121'||(int)DB::connection()->getConfig('port')!==3307)throw new RuntimeException('QA only');
if($argv[1]==='review'){
    if(!preg_match('/^qa-review-(web|api)-[0-9a-f]{8}$/D',$argv[2]))throw new RuntimeException('Isolated review fixture only');
    echo json_encode(['cacheRemoved'=>Cache::forget(CacheService::productDetailKey($argv[2]))]);exit;
}
$order=Order::with(['items','user'])->findOrFail((int)$argv[2]);
if(!str_starts_with($order->user->email,'price-')||!str_ends_with($order->user->email,'@qa.example'))throw new RuntimeException('QA SKU price fixture only');
$item=$order->items->firstOrFail();
echo json_encode(['sameRecipientAsFixture'=>$order->email===$order->user->email,'addressSaved'=>str_contains($order->address,'1 QA Fixture')&&substr_count($order->address,',')>=2,'cartRows'=>DB::table('cart_items')->where('user_id',$order->user_id)->count(),'stock'=>$item->variant->stock ?? DB::table('product_variants')->where('id',$item->product_variant_id)->value('stock'),'quantity'=>$item->quantity,'payment'=>$order->payment_method,'status'=>$order->status,'code'=>$order->order_code]);
