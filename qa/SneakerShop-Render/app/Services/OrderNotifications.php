<?php

namespace App\Services;

use App\Events\NewOrderPlaced;
use App\Events\CustomerOrderCancelled;
use App\Events\OrderStatusUpdated;
use App\Mail\OrderPlacedMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\User;
use Ramsey\Uuid\Uuid;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OrderNotifications
{
    public function placed(Order $order): void
    {
        $this->attempt(fn () => $this->storeAdminAlert($order, 'placed'));
        $this->attempt(fn () => Mail::to($order->email)->send(new OrderPlacedMail($order)));
        $this->attempt(fn () => broadcast(new NewOrderPlaced($order))->toOthers());
    }

    public function statusUpdated(Order $order, bool $notifyAdmin = false): void
    {
        $this->attempt(fn () => Mail::to($order->email)->send(new OrderStatusUpdatedMail($order)));
        $this->attempt(fn () => broadcast(new OrderStatusUpdated($order))->toOthers());
        if ($notifyAdmin) {
            $this->attempt(fn () => $this->storeAdminAlert($order, 'cancelled'));
            $this->attempt(fn () => broadcast(new CustomerOrderCancelled($order->id, $order->order_code))->toOthers());
        }
    }

    public function paymentVerified(Order $order): void
    {
        $this->attempt(fn () => Mail::raw('Cửa hàng đã xác nhận thanh toán cho đơn '.$order->order_code.'.',
            fn ($mail) => $mail->to($order->email)->subject('Đã xác nhận thanh toán · '.$order->order_code)));
    }

    private function storeAdminAlert(Order $order, string $action): void
    {
        User::query()->where('is_admin', true)->eachById(function (User $admin) use ($order, $action) {
            $id = (string) Uuid::uuid5(Uuid::NAMESPACE_URL, 'store-order:'.$admin->id.':'.$order->id.':'.$action);
            $admin->notifications()->firstOrCreate(['id' => $id], [
                'type' => 'store-order',
                'data' => ['order_id' => $order->id, 'order_code' => $order->order_code, 'action' => $action],
            ]);
        });
        app(SupportService::class)->notifyLive();
    }

    private function attempt(callable $send): void
    {
        try {
            $send();
        } catch (Throwable $e) {
            // The order is already committed. Report delivery failure without inviting a duplicate checkout.
            report($e);
        }
    }
}
