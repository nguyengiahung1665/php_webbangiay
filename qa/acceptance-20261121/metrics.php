<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.connections.mysql.database') !== 'sneakershop_qa_acceptance_20261121' || (int)config('database.connections.mysql.port')!==3307) throw new RuntimeException('QA only');
echo json_encode(['jobs'=>Illuminate\Support\Facades\DB::table('jobs')->count(),'failed_jobs'=>Illuminate\Support\Facades\DB::table('failed_jobs')->count(),'orders'=>App\Models\Order::count(),'reviews'=>App\Models\Review::count()]);
