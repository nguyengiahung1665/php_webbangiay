<?php

use Illuminate\Support\Facades\DB;

require __DIR__.'/../../upgrade/verify.php';
if ($connection->getDatabaseName() !== 'sneakershop_upgrade_http') {
    throw new RuntimeException('HTTP QA only.');
}
$fixture = json_decode(file_get_contents(__DIR__.'/race-fixture.json'), true, 512, JSON_THROW_ON_ERROR);
$http = json_decode(file_get_contents(__DIR__.'/checkout-race-http.json'), true, 512, JSON_THROW_ON_ERROR);
$result = [
    'last_stock' => DB::table('product_variants')->where('id', $fixture['last'])->value('stock'),
    'retry_stock' => DB::table('product_variants')->where('id', $fixture['retry'])->value('stock'),
    'last_order_items' => DB::table('order_items')->where('product_variant_id', $fixture['last'])->count(),
    'retry_orders' => DB::table('orders')->where('user_id', $fixture['users']['retry']['id'])->count(),
    'retry_payment_rows' => DB::table('order_payments')->where('order_id', $http['repeated'][0]['id'])->count(),
];
if ($result !== ['last_stock' => 0, 'retry_stock' => 2, 'last_order_items' => 1, 'retry_orders' => 1, 'retry_payment_rows' => 1]) {
    throw new RuntimeException(json_encode($result, JSON_THROW_ON_ERROR));
}
file_put_contents(__DIR__.'/checkout-race-mysql.json', json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));