<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Services\WishlistService;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $wishlist = $request->user()->wishlists()
            ->whereHas('product')
            ->with('product.category', 'product.brand', 'product.images')
            ->latest()
            ->get()
            ->pluck('product');

        return ProductResource::collection($wishlist);
    }

    public function toggle(Request $request, $productId, WishlistService $wishlist)
    {
        $wished = $wishlist->toggle($request->user(), (int) $productId);

        return response()->json(['wished' => $wished]);
    }
}