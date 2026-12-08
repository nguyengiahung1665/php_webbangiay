@extends('admin.layouts.admin')

@section('title', 'Thanh toán chuyển khoản')

@section('content')
<div class="page-header">
    <a class="btn btn-secondary" href="{{ route('admin.payments.settings') }}">Cấu hình nhận tiền</a>
</div>
<section class="card">
    <p class="audit-table-hint">Cuộn ngang để xem thêm cột.</p>
        <div class="table-wrap audit-table-wrap" tabindex="0" role="region" aria-label="Đơn thanh toán chuyển khoản">
        <table class="audit-data-table" role="table">
            <thead role="rowgroup">
                <tr><th>Mã đơn</th><th>Khách hàng</th><th>Tổng tiền</th><th>Tham chiếu</th><th>Biên lai</th><th>Đối chiếu OCR</th><th>Thanh toán</th><th>Thao tác</th></tr>
            </thead>
            <tbody role="rowgroup">
                @forelse($orders as $order)
                    @php($receipt = $order->payment->latestReceipt)
                    <tr role="row">
                        <td role="cell" data-label="Mã đơn">{{ $order->order_code }}</td>
                        <td role="cell" data-label="Khách hàng">{{ $order->full_name }}</td>
                        <td role="cell" data-label="Tổng tiền">{{ number_format($order->total_price, 0, ',', '.') }}₫</td>
                        <td role="cell" data-label="Tham chiếu"><code>{{ $order->payment->reference }}</code></td>
                        <td role="cell" data-label="Biên lai">
                            @if($receipt)
                                <a class="text-link" href="{{ route('admin.payments.receipts.show', [$order, $receipt]) }}">Xem ảnh</a>
                                <br><small>{{ $receipt->uploaded_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</small>
                            @else
                                Chưa gửi
                            @endif
                        </td>
                        <td role="cell" data-label="Đối chiếu OCR">
                            @if($receipt)
                                {{ $receipt->rejected_at ? 'Đã từ chối' : \App\Models\OrderPaymentReceipt::LABELS[$receipt->result] }}
                                @if($receipt->ocr_amount !== null)<br>{{ number_format($receipt->ocr_amount, 0, ',', '.') }}₫@endif
                                @if($receipt->ocr_reference)<br><code>{{ $receipt->ocr_reference }}</code>@endif
                            @else
                                —
                            @endif
                        </td>
                        <td role="cell" data-label="Thanh toán">{{ $order->payment->label }}</td>
                        <td role="cell" data-label="Thao tác"><a class="btn btn-sm btn-primary" href="{{ route('admin.orders.show', $order) }}">Đối soát</a></td>
                    </tr>
                @empty
                    <tr role="row"><td colspan="8">Chưa có đơn chuyển khoản.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
</section>
@endsection
