<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderPaymentService;
use App\Services\CartService;
use App\Services\OrderStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::with('items')->where('user_id', $request->user()->id)
            ->when($request->query('tab') === 'delivered', fn ($query) => $query->confirmedCompletion())
            ->when($request->query('tab') === 'shipping', fn ($query) => $query->where('status', 'shipping'))
            ->when($request->query('tab') === 'cancelled', fn ($query) => $query->where('status', 'cancelled'))
            ->latest()->paginate(10)->withQueryString();

        return view('orders.index', compact('orders'));
    }

    public function show(Request $request, int $id)
    {
        $order = Order::with(['items.product', 'items.variant', 'payment'])
            ->where('user_id', $request->user()->id)->findOrFail($id);

        return view('orders.show', compact('order'));
    }

    public function reportTransfer(Request $request, int $id, OrderPaymentService $payments)
    {
        $payments->reportTransfer($id, $request->user());

        return back()->with('success', 'Đã ghi nhận thông báo. Cửa hàng sẽ kiểm tra sao kê.');
    }

    public function confirm(Request $request, int $id, OrderStatusService $orders)
    {
        $order = $orders->confirmReceipt($id, $request->user());

        return to_route('orders.show', $id)->with('success', $order->completed_at
            ? 'Đơn hàng đã hoàn thành.' : 'Đã ghi nhận xác nhận của bạn. Đơn đang chờ cửa hàng.');
    }

    public function cancel(Request $request, int $id, OrderStatusService $orders)
    {
        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(OrderStatusService::CANCELLATION_REASONS))],
            'details' => ['nullable', 'required_if:reason,other', 'string', 'max:500'],
        ]);
        $reason = $data['reason'] === 'other'
            ? $data['details']
            : OrderStatusService::CANCELLATION_REASONS[$data['reason']];
        $orders->cancelByCustomer($id, $request->user(), $reason);

        return to_route('orders.show', $id)->with('success', 'Đã hủy đơn hàng.');
    }

    public function reorder(Request $request, int $id, CartService $cart)
    {
        $user = $request->user();
        $order = Order::with('items')->where('user_id', $user->id)->findOrFail($id);
        abort_unless($order->canReorder(), 422);

        [$added, $unavailable] = DB::transaction(function () use ($cart, $order, $user) {
            $added = 0;
            $unavailable = [];
            foreach ($order->items->sortBy('product_variant_id') as $item) {
                try {
                    if (! $item->product_id || ! $item->product_variant_id) {
                        throw ValidationException::withMessages(['cart' => 'Biến thể lịch sử không còn bán.']);
                    }
                    $cart->add($user, $item->product_id, $item->product_variant_id, $item->quantity, $item);
                    $added++;
                } catch (ValidationException) {
                    $unavailable[] = $item->product_name.' ('.$item->variant_label.')';
                }
            }

            return [$added, $unavailable];
        }, 3);

        return to_route('cart.index')
            ->with('success', $added ? "Đã thêm {$added} dòng vào giỏ theo giá hiện tại." : null)
            ->with('error', $unavailable ? 'Không thêm được: '.implode(', ', $unavailable) : null);
    }
}
