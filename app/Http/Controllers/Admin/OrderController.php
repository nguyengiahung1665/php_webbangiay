<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Services\OrderStatusService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['user', 'payment']);
        $method = $request->query('payment_method');
        if (in_array($method, [Order::COD, Order::BANK_TRANSFER], true)) {
            $query->where('payment_method', $method);
        }
        $state = $request->query('payment_status');
        if (in_array($state, array_keys(OrderPayment::LABELS), true)) {
            $query->whereHas('payment', fn ($rows) => $rows->where('status', $state));
        }

        if ($request->query('status') === 'both_confirmed') {
            $query->confirmedCompletion();
        } elseif (in_array($request->query('status'), Order::STATUSES, true)) {
            $query->where('status', $request->query('status'));
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show($id)
    {
        $order = Order::with(['items.product', 'items.variant', 'user', 'events.actor', 'payment.verifier', 'payment.latestReceipt'])->findOrFail($id);

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, $id)
    {
        $data = $request->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);
        app(OrderStatusService::class)->update((int) $id, $data['status'], $request->user());

        return back()->with('success', 'Cập nhật trạng thái đơn hàng thành công!');
    }
}
