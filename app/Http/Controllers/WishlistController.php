<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\WishlistService;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request, WishlistService $service)
    {
        $ids = $service->ids($request);
        $products = Product::active()->whereIn('id', $ids)
            ->with(['category', 'brand', 'images'])->withAvg('reviews', 'rating')->get()->keyBy('id');
        $wishlist = collect($ids)->map(fn ($id) => $products->get($id))->filter();

        return view('wishlist.index', compact('wishlist'));
    }

    public function toggle(Request $request, int $productId, WishlistService $wishlist)
    {
        $wished = $request->user()
            ? $wishlist->toggle($request->user(), $productId)
            : $wishlist->toggleGuest($request, $productId);

        if ($request->wantsJson()) {
            return response()->json(['wished' => $wished, 'count' => count($wishlist->ids($request))]);
        }

        return back();
    }
}
