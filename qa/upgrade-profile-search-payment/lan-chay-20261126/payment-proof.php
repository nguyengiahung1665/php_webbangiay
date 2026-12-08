<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../upgrade/verify.php';
if ($connection->getDatabaseName() !== 'sneakershop_upgrade_http') throw new RuntimeException('HTTP QA only.');
$fixture = json_decode(file_get_contents(__DIR__.'/fixtures.json'), true, 512, JSON_THROW_ON_ERROR);
$check = json_decode(file_get_contents(__DIR__.'/browser-order.json'), true, 512, JSON_THROW_ON_ERROR);
$order = Order::with('payment')->findOrFail($check['bankOrderId']);
$cash = Order::with('payment')->where('user_id', $fixture['roles']['cash']['id'])->sole();
$proof = [
    'schema' => $connection->getDatabaseName(), 'bank_reference' => $order->payment->reference,
    'bank_order' => $order->status, 'bank_payment' => $order->payment->status, 'bank_amount' => $order->payment->expected_amount,
    'bank_payment_rows' => $order->payment()->count(), 'bank_verification_audit' => DB::table('audit_logs')->where('action', 'order_payment_verified')->where('resource_id', $order->id)->count(),
    'bank_verification_event' => $order->events()->where('action', 'payment_verified')->count(), 'cod_payment' => $cash->payment->status,
    'stock_before' => $fixture['stock'], 'stock_after' => ProductVariant::findOrFail($fixture['sku'])->stock,
    'bank_loyalty_entries' => DB::table('loyalty_ledger')->where('order_id', $order->id)->count(),
];
if ($order->payment->reference !== $check['reference'] || $order->status !== 'pending' || $order->payment->status !== 'paid'
    || $order->payment->expected_amount !== $check['amount'] || $proof['bank_payment_rows'] !== 1 || $proof['bank_verification_audit'] !== 1
    || $proof['bank_verification_event'] !== 1 || $cash->payment->status !== 'pending' || $proof['stock_after'] !== $proof['stock_before'] - 2
    || $proof['bank_loyalty_entries'] !== 0) {
    throw new RuntimeException('Kết quả đối soát không khớp.');
}
file_put_contents(__DIR__.'/payment-proof.json', json_encode($proof, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
echo json_encode($proof, JSON_THROW_ON_ERROR)."\n";
