<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Rules\VietnamesePhone;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}
    public function index(Request $request) { return response()->json(['success' => true, 'message' => 'Lấy đơn hàng thành công.', 'data' => OrderResource::collection(Order::with(['items', 'payment'])->where('user_id', $request->user()->id)->latest()->paginate(10))]); }
    public function show(Request $request, int $id) { $order = Order::with(['items.variant', 'payment'])->where('user_id', $request->user()->id)->findOrFail($id); return response()->json(['success' => true, 'message' => 'Lấy đơn hàng thành công.', 'data' => new OrderResource($order)]); }
    public function store(Request $request) {
        $data = $request->validate(['full_name' => 'required|string|max:255', 'email' => 'required|email|max:255', 'phone' => ['required', new VietnamesePhone], 'address' => 'required|string|max:500', 'note' => 'nullable|string|max:1000'], ['phone.required' => 'Vui lòng nhập số điện thoại.']);
        $request->merge(['checkout_key' => $request->header('Idempotency-Key')]);
        $options = $request->validate(['coupon' => 'nullable|string|max:40|regex:/^[A-Za-z0-9_-]+$/', 'checkout_key' => 'nullable|uuid', 'payment_method' => 'sometimes|required|in:cod,bank_transfer']);
        $order = $this->orders->createFromCart($request->user(), $data, $options['coupon'] ?? null, $options['checkout_key'] ?? null, $options['payment_method'] ?? Order::COD);
        $order->load('payment');
        return response()->json(['success' => true, 'message' => 'Đặt hàng thành công.', 'data' => new OrderResource($order)], 201);
    }
}
