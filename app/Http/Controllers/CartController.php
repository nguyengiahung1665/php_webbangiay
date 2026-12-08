<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function index()
    {
        $cartItems = CartItem::with(['product', 'variant'])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        $subtotal = $cartItems->sum(fn ($item) => $item->subtotal);

        return view('cart.index', compact('cartItems', 'subtotal'));
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'product_variant_id' => 'nullable|exists:product_variants,id',
            'quantity' => 'required|integer|min:1|max:99',
        ]);

        app(CartService::class)->add($request->user(), (int) $data['product_id'], (int) ($data['product_variant_id'] ?? 0), (int) $data['quantity']);

        return redirect('/gio-hang')->with('success', 'Đã thêm vào giỏ hàng!');
    }

    public function update(Request $request, $id)
    {
        $item = CartItem::where('user_id', Auth::id())->findOrFail($id);

        $data = $request->validate([
            'quantity' => 'required|integer|min:1|max:99',
        ]);

        app(CartService::class)->update($request->user(), (int) $id, (int) $data['quantity']);

        return back()->with('success', 'Đã cập nhật số lượng!');
    }

    public function remove($id)
    {
        $item = CartItem::where('user_id', Auth::id())->findOrFail($id);
        $item->delete();

        return back()->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng!');
    }
}
