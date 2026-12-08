@php($payment = $order->payment)
<section class="panel order-payment" aria-label="Thanh toán">
    <h2>{{ $order->payment_method_label }}</h2>
    <p><span @class(['badge', 'badge-green' => $payment?->status === 'paid', 'badge-yellow' => $payment?->status !== 'paid'])>{{ $order->payment_status_label }}</span></p>
    <dl><dt>Số tiền</dt><dd>{{ number_format($payment?->expected_amount ?? $order->total_price, 0, ',', '.') }}₫</dd></dl>
    @if($payment?->acceptsTransferFor($order))
        <a class="btn btn-primary" href="{{ route('orders.transfer.show', $order) }}">Mở trang thanh toán chuyển khoản</a>
    @elseif($order->payment_method === \App\Models\Order::BANK_TRANSFER && $payment?->status !== 'paid')
        <p>Nếu bạn đã chuyển tiền, hãy <a class="text-link" href="{{ route('support.index') }}">liên hệ cửa hàng</a> để đối soát.</p>
    @endif
</section>
