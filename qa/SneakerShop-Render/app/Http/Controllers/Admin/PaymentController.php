<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankTransferSetting;
use App\Models\Order;
use App\Models\OrderPaymentReceipt;
use App\Services\ActivityJournal;
use App\Services\OrderPaymentService;
use App\Services\PaymentReceiptVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function transfers()
    {
        $orders = Order::where('payment_method', Order::BANK_TRANSFER)->whereHas('payment')
            ->with('payment.latestReceipt')->latest('id')->paginate(20);

        return response()->view('admin.orders.transfers', compact('orders'))->header('Cache-Control', 'private, no-store');
    }

    public function receipt(int $id, int $receiptId, PaymentReceiptVerificationService $receipts)
    {
        $receipt = OrderPaymentReceipt::where('order_id', $id)->findOrFail($receiptId);

        return $receipts->preview($receipt);
    }

    public function reject(int $id, int $receiptId, Request $request, PaymentReceiptVerificationService $receipts)
    {
        $receipts->rejectByAdmin($id, $receiptId, $request->user());

        return back()->with('success', 'Đã từ chối biên lai. Khách hàng có thể gửi lại.');
    }

    public function settings()
    {
        $settings = BankTransferSetting::find(1) ?? new BankTransferSetting;

        return response()->view('admin.orders.payment-settings', compact('settings'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $request, ActivityJournal $journal)
    {
        $data = $request->validate([
            'enabled' => 'required|boolean', 'bank_name' => 'nullable|required_if:enabled,1|string|max:100',
            'account_name' => 'nullable|required_if:enabled,1|string|max:120',
            'account_number' => 'nullable|required_if:enabled,1|digits_between:4,30',
            'hold_minutes' => 'nullable|required_if:enabled,1|integer|min:5|max:10080',
            'vietqr_bin' => ['nullable', 'string', 'regex:/^\d{6}$/D'],
        ]);
        DB::transaction(function () use ($request, $data, $journal) {
            $settings = BankTransferSetting::whereKey(1)->lockForUpdate()->first() ?? new BankTransferSetting;
            $settings->id = 1;
            $settings->fill($data)->save();
            $journal->audit($request->user(), 'payment_settings_updated', 'payment_settings', 1, [
                'enabled' => $settings->enabled, 'hold_minutes' => $settings->hold_minutes, 'vietqr_bin' => $settings->vietqr_bin,
            ]);
        }, 3);

        return back()->with('success', 'Đã lưu cấu hình chuyển khoản.');
    }

    public function verify(Request $request, int $id, OrderPaymentService $payments)
    {
        $data = $request->validate([
            'amount' => 'required|integer|min:0|max:999999999999999',
            'reference' => 'nullable|string|max:40',
            'transaction' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_.-]+$/D'],
            'verified' => 'accepted',
        ]);
        $payments->verify($id, $request->user(), (int) $data['amount'], $data['reference'] ?? null, $data['transaction'] ?? null);

        return back()->with('success', 'Đã xác nhận thanh toán.');
    }
}
