<?php

namespace App\Http\Controllers;

use App\Models\BankTransferSetting;
use App\Models\CartItem;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\CheckoutPricing;
use Illuminate\Support\Str;
use App\Rules\VietnamesePhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function index(Request $request, CheckoutPricing $pricing)
    {
        $cartItems = CartItem::with(['product', 'variant'])->where('user_id', Auth::id())->get();
        if ($cartItems->isEmpty()) {
            return redirect('/gio-hang')->with('error', 'Giỏ hàng trống!');
        }
        if ($cartItems->contains(fn ($item) => ! $item->product || ! $item->product->status || ! $item->variant || ! $item->variant->status)) {
            return redirect('/gio-hang')->with('error', 'Sản phẩm trong giỏ không còn bán. Vui lòng cập nhật giỏ hàng.');
        }
        $coupon = $request->session()->get('checkout_coupon');
        $couponError = null;
        try {
            $quote = $pricing->quote($request->user(), $cartItems, $coupon);
        } catch (ValidationException $e) {
            $couponError = $e->errors()['coupon'][0];
            $request->session()->forget('checkout_coupon');
            $coupon = null;
            $quote = $pricing->quote($request->user(), $cartItems, null);
        }
        ['subtotal' => $subtotal, 'shipping' => $shippingFee, 'total' => $total] = $quote;
        $checkoutKey = (string) Str::uuid();
        $locations = $this->locations();
        $bankAvailable = $total > 0 && BankTransferSetting::available() !== null;

        return view('checkout.index', compact('cartItems', 'subtotal', 'shippingFee', 'total', 'locations', 'quote', 'coupon', 'couponError', 'checkoutKey', 'bankAvailable'));
    }

    public function coupon(Request $request, CheckoutPricing $pricing)
    {
        $data = $request->validate(['coupon' => 'nullable|string|max:40|regex:/^[A-Za-z0-9_-]+$/']);
        $code = $data['coupon'] ?? null;
        if ($code) {
            $items = $request->user()->cartItems()->with(['product', 'variant'])->get();
            if ($items->isEmpty() || $items->contains(fn ($item) => ! $item->variant?->status || ! $item->product?->status)) {
                return to_route('cart.index')->with('error', 'Vui lòng cập nhật giỏ hàng.');
            }
            $pricing->quote($request->user(), $items, $code);
        }
        $request->session()->put('checkout_coupon', $code);

        return to_route('checkout.index');
    }

    public function placeOrder(Request $request, OrderService $orders)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => ['required', new VietnamesePhone],
            'province_code' => 'required|string|max:10',
            'ward_code' => 'required|string|max:10',
            'address_detail' => 'required|string|max:255',
            'note' => 'nullable|string|max:1000',
            'checkout_key' => 'nullable|uuid',
            'payment_method' => 'sometimes|required|in:cod,bank_transfer',
        ], ['phone.required' => 'Vui lòng nhập số điện thoại.']);
        $province = collect($this->locations())->firstWhere('code', $data['province_code']);
        if (! $province) {
            throw ValidationException::withMessages(['province_code' => ['Tỉnh/thành phố đã chọn không hợp lệ.']]);
        }
        $ward = collect($province['wards'])->firstWhere('code', $data['ward_code']);
        if (! $ward) {
            throw ValidationException::withMessages(['ward_code' => ['Phường/xã không thuộc tỉnh/thành phố đã chọn.']]);
        }
        $data['address'] = implode(', ', [trim($data['address_detail']), $ward['name'], $province['name']]);
        $order = $orders->createFromCart($request->user(), $data, $request->session()->get('checkout_coupon'), $data['checkout_key'] ?? null, $data['payment_method'] ?? Order::COD);
        $request->session()->forget('checkout_coupon');

        return $this->pendingTransferRedirect($order) ?? to_route('checkout.success', $order);
    }

    public function success(string $id)
    {
        $order = Order::with('payment')->where('user_id', Auth::id())->findOrFail($id);

        return $this->pendingTransferRedirect($order)
            ?? response()->view('checkout.success', compact('order'))->header('Cache-Control', 'private, no-store');
    }

    private function pendingTransferRedirect(Order $order): ?RedirectResponse
    {
        if ($order->payment_method !== Order::BANK_TRANSFER || $order->payment?->status === 'paid') {
            return null;
        }

        return to_route($order->payment ? 'orders.transfer.show' : 'orders.show', $order);
    }

    private function locations(): array
    {
        $path = resource_path('data/vietnam-addresses.json');

        if (! is_file($path)) {
            return [];
        }

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }
}
