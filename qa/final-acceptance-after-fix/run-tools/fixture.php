<?php
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

$app=require getenv('SNEAKER_FINAL_RUNTIME').'/bootstrap-qa.php';
$app->make(Kernel::class)->bootstrap();
if ((int) DB::connection()->getConfig('port')!==3307
    || DB::connection()->getDatabaseName()!=='sneakershop_qa_after_fix'
    || !str_contains(storage_path(),'sneakershop-final-acceptance-qa')) {
    throw new RuntimeException('QA database/storage required');
}
$mode=$argv[1]??'';
if ($mode==='forget-pdp') {
    if (!str_starts_with($argv[2], 'qa-final-')) throw new RuntimeException('QA product required');
    $key=App\Services\CacheService::productDetailKey($argv[2]);
    $cache=Illuminate\Support\Facades\Cache::class;
    $present=$cache::has($key);
    $forgotten=$cache::forget($key);
    echo json_encode(['warm'=>$present,'forgotten'=>$forgotten,'existsAfter'=>$cache::has($key)],JSON_THROW_ON_ERROR);
    exit;
}
if ($mode==='signed') {
    $id=Str::lower(Str::random(12));
    $disk=Storage::disk('local');
    $download='acceptance/read-'.$id.'.txt';
    $upload='acceptance/write-'.$id.'.txt';
    $disk->put($download,'QA signed download');
    echo json_encode(['get'=>$disk->temporaryUrl($download,now()->addMinutes(4)),
        'expired'=>$disk->temporaryUrl($download,now()->subMinute()),
        'put'=>$disk->temporaryUploadUrl($upload,now()->addMinutes(4))['url'],
        'expiredPut'=>$disk->temporaryUploadUrl($upload,now()->subMinute())['url'],
        'privatePath'=>$download, 'writePath'=>$upload],JSON_THROW_ON_ERROR);
    exit;
}
if ($mode==='cli') {
    $parent=Product::where('slug','qa-final-legacy')->firstOrFail();
    $p=$parent->replicate();
    $p->slug='qa-final-cli-'.Str::lower(Str::random(10));
    $p->save();
    if (in_array($argv[2],['both','size'],true)) $p->sizes()->create(['size'=>'42','stock'=>7]);
    if (in_array($argv[2],['both','color'],true)) $p->colors()->create(['color_name'=>'Red','color_code'=>'#FF0000','stock'=>5]);
    echo json_encode(['id'=>$p->id],JSON_THROW_ON_ERROR);
    exit;
}
if ($mode==='storage-check') {
    echo json_encode(['content'=>Storage::disk('local')->get($argv[2])],JSON_THROW_ON_ERROR);
    exit;
}

if ($mode==='catalog') {
    $key=Str::lower(Str::random(9));
    $n=max(1,min(40,(int)($argv[2]??'1')));
    $category=App\Models\Category::create(['name'=>'QA Scenario '.$key,'slug'=>'qa-scenario-'.$key,'status'=>true]);
    $brand=App\Models\Brand::create(['name'=>'QA Brand '.$key,'slug'=>'qa-brand-'.$key,'status'=>true]);
    $products=[];
    for($i=1;$i<=$n;$i++){
        $p=Product::create(['name'=>'QA Matrix '.$key.' '.$i,'slug'=>'qa-matrix-'.$key.'-'.$i,
            'category_id'=>$category->id,'brand_id'=>$brand->id,'price'=>500000,'status'=>true,'featured'=>false,
            'description'=>'QA generated matrix']);
        $v=$p->variants()->create(['sku'=>'QAF-MATRIX-'.$key.'-'.$i,'size'=>'42','color_name'=>'Black','color_code'=>'#101010',
            'price'=>650000,'status'=>true,'stock'=>3]);
        $img=$p->images()->create(['image'=>'products/qa-final-gallery.jpg','sort_order'=>1]);
        $products[]=['id'=>$p->id,'slug'=>$p->slug,'variant'=>$v->id,'sku'=>$v->sku,'image'=>$img->id];
    }
    echo json_encode(['key'=>$key,'products'=>$products,'category'=>['id'=>$category->id,'slug'=>$category->slug,'name'=>$category->name],
        'brand'=>['id'=>$brand->id,'slug'=>$brand->slug,'name'=>$brand->name]],JSON_THROW_ON_ERROR);
    exit;
}
if ($mode==='hold-review') {
    $uid=(int) $argv[2];
    $product=(int) $argv[3];
    $file=getenv('SNEAKER_FINAL_RUNTIME').'/execution/review-race-ready.ndjson';
    DB::beginTransaction();
    DB::table('reviews')->where('user_id',$uid)->where('product_id',$product)->lockForUpdate()->get();
    DB::table('users')->where('id',$uid)->lockForUpdate()->first();
    file_put_contents($file,json_encode(['marker'=>(string) $argv[4],'connection'=>(int) DB::selectOne('SELECT CONNECTION_ID() AS id')->id]).PHP_EOL,FILE_APPEND);
    usleep(3700000);
    DB::commit();
    echo json_encode(['released'=>true],JSON_THROW_ON_ERROR);
    exit;
}
if (!in_array($mode,['user','reset-age'],true)) throw new RuntimeException('Unknown QA fixture operation');
if ($mode==='reset-age') {
    $created=DB::table('password_reset_tokens')->where('email',$argv[2])->update(['created_at'=>now()->subMinutes(63)]);
    echo json_encode(['aged'=>$created],JSON_THROW_ON_ERROR);
    exit;
}
$actor=$argv[2]??'CUSTOMER_A';
$pass=Str::random(30);
$user=User::create(['email'=>'contract-'.Str::lower(Str::random(14)).'@qa.test','password'=>$pass,
    'is_admin'=>$actor==='ADMIN','name'=>'QA '.$actor,'phone'=>'0900000010']);
$p=Product::where('slug','qa-final-reviewed')->firstOrFail();
$v=$p->variants()->firstOrFail();
$o=$user->orders()->create(['order_code'=>'QAF-CONTRACT-'.strtoupper(Str::random(10)), 'user_id'=>$user->id,
    'full_name'=>'QA recipient '.$actor,'email'=>$user->email,'phone'=>'0900000010','address'=>'QA recipient address',
    'shipping_fee'=>0,'total_price'=>$v->final_price,'status'=>'pending','payment_method'=>'cod']);
$o->items()->create(['product_id'=>$p->id,'product_variant_id'=>$v->id,'product_name'=>$p->name,
    'product_price'=>$v->final_price,'quantity'=>1,'variant_size'=>$v->size,'variant_color_name'=>$v->color_name,'variant_sku'=>$v->sku]);
echo json_encode(['email'=>$user->email,'password'=>$pass,'id'=>$user->id,'order'=>$o->id,'code'=>$o->order_code],JSON_THROW_ON_ERROR);
