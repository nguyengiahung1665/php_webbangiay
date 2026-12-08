<?php

namespace App\Services;

use App\Models\BankTransferSetting;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderPaymentService
{
    public function initialize(Order $order): void
    {
        $bank = $order->payment_method === Order::BANK_TRANSFER;
        $details = ['status' => OrderPayment::COD_PENDING, 'expected_amount' => $order->total_price];
        if ($bank) {
            $settings = BankTransferSetting::available();
            if (! $settings || $order->total_price <= 0) {
                $this->reject('payment_method', 'Chuyển khoản hiện không khả dụng cho đơn này.');
            }
            $details += [
                'expires_at' => now()->addMinutes($settings->hold_minutes),
                'bank_snapshot' => $settings->only(['bank_name', 'account_name', 'account_number', 'vietqr_bin']),
            ];
            $details['status'] = 'awaiting_transfer';
        }
        if (! $bank) {
            $order->payment()->create($details);

            return;
        }

        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                $order->payment()->create($details + ['reference' => 'SNK'.strtoupper(bin2hex(random_bytes(8)))]);

                return;
            } catch (UniqueConstraintViolationException $error) {
                if ($attempt === 2 || ! str_contains($error->getMessage(), 'order_payments_reference_unique')) {
                    throw $error;
                }
            }
        }
    }

    public function reportTransfer(int $id, User $customer): void
    {
        abort_if($customer->is_admin, 403);
        DB::transaction(function () use ($id, $customer) {
            $order = Order::where('user_id', $customer->id)->lockForUpdate()->findOrFail($id);
            $payment = $order->payment()->lockForUpdate()->firstOrFail();
            if (! $payment->acceptsTransferFor($order)) {
                $this->reject('payment', 'Đơn không còn nhận thông báo chuyển khoản. Vui lòng liên hệ cửa hàng.');
            }
            if ($payment->status === 'awaiting_verification') {
                return;
            }
            $payment->update(['status' => 'awaiting_verification', 'reported_at' => now()]);
            $order->recordEvent('transfer_reported', $customer, 'customer', $order->status);
        }, 3);
    }

    public function verify(int $id, User $admin, int $amount, ?string $reference, ?string $transaction): void
    {
        abort_unless($admin->is_admin, 403);

        $buyerId = Order::findOrFail($id, ['id', 'user_id'])->user_id;
        try {
            DB::transaction(function () use ($id, $admin, $amount, $reference, $transaction, $buyerId) {
                User::whereKey($buyerId)->lockForUpdate()->firstOrFail();
                $order = Order::whereKey($id)->lockForUpdate()->firstOrFail();
                $payment = $order->payment()->lockForUpdate()->firstOrFail();
                $bank = $order->payment_method === Order::BANK_TRANSFER;
                $digest = $bank && $transaction ? hash('sha256', strtoupper(trim($transaction))) : null;

                if ($amount !== $payment->expected_amount || $amount !== $order->total_price) {
                    $this->reject('amount', 'Số tiền thực nhận phải khớp số tiền của đơn.');
                }
                if ($bank && ($reference !== $payment->reference || ! $digest)) {
                    $this->reject('reference', 'Đối chiếu nội dung chuyển khoản và mã giao dịch trên sao kê.');
                }
                if ($payment->status === 'paid') {
                    if ($payment->bank_transaction_digest !== $digest) {
                        $this->reject('transaction', 'Đơn đã được đối soát với giao dịch khác.');
                    }
                    return;
                }

                $eligible = $bank
                    ? $payment->acceptsTransferFor($order)
                    : $payment->status === OrderPayment::COD_PENDING && in_array($order->status, ['shipping', 'delivered', 'completed'], true);
                if (! $eligible) {
                    $this->reject('payment', 'Đơn không ở trạng thái cho phép xác nhận tiền.');
                }

                $payment->update(['status' => 'paid', 'verified_at' => now(), 'verified_by' => $admin->id, 'bank_transaction_digest' => $digest]);
                if (! $bank && $order->status === 'completed' && $order->completed_at && $order->shop_delivered_at && $order->customer_received_at) {
                    app(LoyaltyService::class)->recordCompletion($order);
                }
                $order->recordEvent('payment_verified', $admin, 'admin', $order->status);
                DB::afterCommit(fn () => app(OrderNotifications::class)->paymentVerified($order));
            }, 3);
        } catch (UniqueConstraintViolationException $error) {
            if (! str_contains($error->getMessage(), 'bank_transaction_digest_unique')) {
                throw $error;
            }
            $this->reject('transaction', 'Giao dịch ngân hàng này đã được gán cho một đơn khác.');
        }
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
