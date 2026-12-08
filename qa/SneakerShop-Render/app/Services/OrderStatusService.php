<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    public const CANCELLATION_REASONS = [
        'changed_mind' => 'Tôi đổi ý',
        'incorrect_details' => 'Thông tin nhận hàng chưa đúng',
        'ordered_wrong' => 'Tôi đặt nhầm sản phẩm',
        'other' => 'Khác',
    ];

    public function update(int $id, string $status, User $actor): Order
    {
        abort_unless($actor->is_admin, 403);

        return $this->change($id, null, function (Order $order) use ($actor, $status) {
            if ($order->status === $status || ($status === 'delivered' && $order->shop_delivered_at)) {
                return false;
            }
            if (! in_array($status, $order->allowedStatusTransitions(), true)) {
                $this->invalidTransition();
            }

            $previousStatus = $order->status;
            $order->status = $status;
            if ($status === 'cancelled') {
                $this->cancel($order, $actor, 'admin', 'Cửa hàng hủy đơn', $previousStatus);

                return true;
            }
            if ($status === 'delivered') {
                $order->shop_delivered_at = now();
                $order->shop_delivered_by = $actor->id;
            }
            $order->save();
            $order->recordEvent($status === 'delivered' ? 'shop_delivered' : 'status_changed', $actor, 'admin', $previousStatus);
            $this->completeIfConfirmed($order, $actor, 'admin');

            return true;
        });
    }

    public function confirmReceipt(int $id, User $actor): Order
    {
        abort_if($actor->is_admin, 403);

        return $this->change($id, $actor, function (Order $order) use ($actor) {
            if ($order->customer_received_at) {
                return false;
            }
            if (! in_array($order->status, ['shipping', 'delivered'], true)) {
                $this->invalidTransition();
            }
            $order->customer_received_at = now();
            $order->customer_received_by = $actor->id;
            $order->save();
            $order->recordEvent('customer_received', $actor, 'customer', $order->status);
            $this->completeIfConfirmed($order, $actor, 'customer');

            return true;
        });
    }

    public function cancelByCustomer(int $id, User $actor, string $reason): Order
    {
        abort_if($actor->is_admin, 403);

        return $this->change($id, $actor, function (Order $order) use ($actor, $reason) {
            if ($order->status === 'cancelled') {
                return false;
            }
            if (! $order->canCustomerCancel()) {
                $this->invalidTransition();
            }
            $this->cancel($order, $actor, 'customer', $reason, $order->status);

            return true;
        });
    }

    public function expireTransfer(int $id): void
    {
        $this->change($id, null, function (Order $order) {
            $payment = $order->payment;
            if ($order->status !== 'pending' || ! $payment?->awaitingTransfer() || ! $payment->pastDeadline()) {
                return false;
            }
            $this->cancel($order, null, 'system', 'Hết hạn giữ hàng do chưa xác minh chuyển khoản.', $order->status, expired: true);

            return true;
        });
    }

    private function change(int $id, ?User $owner, callable $operation): Order
    {
        $userId = $owner?->id ?? Order::findOrFail($id, ['id', 'user_id'])->user_id;
        return DB::transaction(function () use ($id, $owner, $operation, $userId) {
            User::whereKey($userId)->lockForUpdate()->firstOrFail();
            $order = Order::query()->when($owner, fn ($query) => $query->where('user_id', $owner->id))
                ->lockForUpdate()->findOrFail($id);
            $order->setRelation('payment', $order->payment()->lockForUpdate()->first());
            if ($operation($order)) {
                DB::afterCommit(function () use ($order, $owner) {
                    app(OrderNotifications::class)->statusUpdated($order, $owner !== null && $order->status === 'cancelled');
                    if ($order->status === 'cancelled') {
                        foreach ($order->items()->with('product')->get()->pluck('product.slug')->filter()->unique() as $slug) {
                            CacheService::forgetProduct($slug);
                        }
                    }
                });
            }

            return $order;
        }, 3);
    }

    private function cancel(Order $order, ?User $actor, string $source, string $reason, string $previousStatus, bool $expired = false): void
    {
        if ($order->payment?->status === 'paid') {
            $this->invalidTransition();
        }
        $restocked = [];
        foreach ($order->items()->whereNotNull('product_variant_id')->orderBy('product_variant_id')->get() as $item) {
            if (ProductVariant::withTrashed()->whereKey($item->product_variant_id)->increment('stock', $item->quantity)) {
                $restocked[] = ['variant_id' => $item->product_variant_id, 'quantity' => $item->quantity];
            }
        }
        if ($restocked) {
            app(ActivityJournal::class)->audit($actor, 'order_restocked', 'order', $order->id, ['lines' => $restocked]);
        }
        $order->forceFill([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => $actor?->id,
            'cancellation_reason' => $reason,
        ])->save();
        $order->payment?->update(['status' => $expired ? 'expired' : 'cancelled']);
        $order->recordEvent($expired ? 'payment_expired' : 'cancelled', $actor, $source, $previousStatus);
    }

    private function completeIfConfirmed(Order $order, User $actor, string $source): void
    {
        if ($order->shop_delivered_at && $order->customer_received_at && ! $order->completed_at) {
            $previousStatus = $order->status;
            $order->forceFill(['status' => 'completed', 'completed_at' => now()])->save();
            if (! $order->payment || $order->payment->status === 'paid') {
                app(LoyaltyService::class)->recordCompletion($order);
            }
            $order->recordEvent('completed', $actor, $source, $previousStatus);
        }
    }

    private function invalidTransition(): never
    {
        throw ValidationException::withMessages(['status' => ['Không thể chuyển đơn hàng sang trạng thái đã chọn.']]);
    }
}
