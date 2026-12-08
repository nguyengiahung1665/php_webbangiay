<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\RasterImage;
use App\Services\VisualCatalogIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class VisualSearchController extends Controller
{
    public function index()
    {
        return view('products.visual-search');
    }

    public function search(Request $request, RasterImage $raster, VisualCatalogIndex $index)
    {
        $request->validate(['photo' => 'required|file|max:6144']);
        if (! extension_loaded('gd') || ! Schema::hasTable('product_visual_index')) {
            return response()->view('products.visual-search', ['searchUnavailable' => true], 503,
                ['Cache-Control' => 'private, no-store']);
        }
        $photo = $request->file('photo');
        $ids = $index->search($raster->upload($photo, 'photo'), hash_file('sha256', $photo->getRealPath()));
        $products = Product::active()->whereHas('variants', fn ($variants) => $variants->sellable())
            ->with(['brand', 'category', 'images'])->withAvg('reviews', 'rating')->whereKey($ids)->get()->keyBy('id');
        $products = collect($ids)->map(fn ($id) => $products->get($id))->filter()->values();
        $wishlistProductIds = app(\App\Services\WishlistService::class)->ids($request);

        return response()->view('products.visual-search', compact('products', 'wishlistProductIds'), 200, ['Cache-Control' => 'private, no-store']);
    }
}
