<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderPaymentReceipt;
use App\Services\PaymentQr;
use App\Services\PaymentReceiptVerificationService;
use Illuminate\Http\Request;

class BankTransferController extends Controller
{
    public function show(Request $request, int $id, PaymentQr $qr)
    {
        $order = $this->ownedOrder($request, $id);
        $payment = $order->payment;
        if ($payment->status === 'paid') {
            return to_route('checkout.success', $order);
        }

        $receipt = $payment->latestReceipt()->first();
        $image = $payment->acceptsTransferFor($order) ? $qr->image($payment) : null;

        return response()->view('orders.bank-transfer', compact('order', 'payment', 'receipt', 'image'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function status(Request $request, int $id)
    {
        $order = $this->ownedOrder($request, $id);

        return response()->json([
            'success_url' => $order->payment->status === 'paid' ? route('checkout.success', $order, absolute: false) : null,
            'status' => $order->payment->status,
            'waiting' => $order->payment->acceptsTransferFor($order),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, int $id, PaymentReceiptVerificationService $receipts)
    {
        $order = $this->ownedOrder($request, $id);
        $data = $request->validate([
            'receipt' => ['required', 'file', 'max:5120', 'mimetypes:image/jpeg,image/png,image/webp'],
            'manual_review' => ['sometimes', 'accepted'],
        ], [
            'receipt.required' => 'Chọn ảnh giao dịch để gửi.',
            'receipt.max' => 'Ảnh giao dịch tối đa 5 MB.',
            'receipt.mimetypes' => 'Chọn ảnh JPEG, PNG hoặc WebP hợp lệ.',
        ]);
        [$receipt, $payment] = $receipts->submit($order, $request->user(), $data['receipt'], $request->boolean('manual_review'));

        if ($payment->status === 'paid') {
            return to_route('checkout.success', $order);
        }

        return to_route('orders.transfer.show', $order)
            ->with($receipt->result === 'matched' || $receipt->manual_review ? 'success' : 'error',
                $receipt->result === 'matched' || $receipt->manual_review
                    ? 'Thông tin chuyển khoản đã được tiếp nhận và đang chờ xác minh.'
                    : OrderPaymentReceipt::LABELS[$receipt->result]);
    }

    public function receipt(Request $request, int $id, int $receiptId, PaymentReceiptVerificationService $receipts)
    {
        $order = $this->ownedOrder($request, $id);

        return $receipts->preview($order->payment->receipts()->findOrFail($receiptId));
    }

    private function ownedOrder(Request $request, int $id): Order
    {
        $order = Order::with('payment')->where('user_id', $request->user()->id)
            ->where('payment_method', Order::BANK_TRANSFER)->findOrFail($id);
        abort_unless($order->payment, 404);

        return $order;
    }
}
