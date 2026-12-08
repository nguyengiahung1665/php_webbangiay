<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CacheService;
use App\Services\CatalogColors;
use App\Services\WishlistService;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        // query() includes the category or brand merged by the landing route.
        $filters = array_filter(Arr::only($request->query(), [
            'category', 'brand', 'min_price', 'max_price', 'size', 'color', 'sale', 'featured', 'search', 'sort',
        ]), fn ($value) => is_string($value) && $value !== '');
        $page = Paginator::resolveCurrentPage();
        $request->query->replace($filters + ['page' => $page]);

        $cacheKey = CacheService::productListKey($filters, $page);
        $cached = Cache::remember($cacheKey, CacheService::TTL_SHORT, function () use ($request, $page) {
            return $this->buildProductQuery($request)->orderByDesc('id')->paginate(12, page: $page);
        });
        $products = (clone $cached)->withPath(route('products.index', absolute: false))->appends($filters);

        // [CACHE] Danh mục & thương hiệu dùng cho bộ lọc - ít thay đổi
        // nên cache lâu hơn (1 giờ), tự xoá khi admin CRUD danh mục/thương hiệu.
        $categories = CacheService::categories();
        $brands = CacheService::brands();
        $sizes = ProductVariant::query()->sellable()->whereHas('product', fn ($product) => $product->active())->whereNotNull('size')
            ->where('size', '!=', '')->distinct()->orderBy('size')->pluck('size');
        $colors = app(CatalogColors::class)->options();
        $wishlistProductIds = app(WishlistService::class)->ids(request());

        return view('products.index', compact('products', 'categories', 'brands', 'sizes', 'colors', 'wishlistProductIds', 'filters'));
    }

    protected function buildProductQuery(Request $request)
    {
        $query = Product::active()->with(['category', 'brand', 'images'])->withAvg('reviews', 'rating');

        // Filter theo danh mục
        if ($request->filled('category')) {
            $category = Category::active()->where('slug', $request->category)->first();
            $query->where('category_id', $category?->id ?? 0);
        }

        // Filter theo thương hiệu
        if ($request->filled('brand')) {
            $brand = Brand::active()->where('slug', $request->brand)->first();
            $query->where('brand_id', $brand?->id ?? 0);
        }

        // Filter theo giá
        if ($request->filled('min_price')) {
            $query->whereRaw('COALESCE(sale_price, price) >= ?', [(int) $request->min_price]);
        }
        if ($request->filled('max_price')) {
            $query->whereRaw('COALESCE(sale_price, price) <= ?', [(int) $request->max_price]);
        }

        // Size và màu phải cùng tồn tại trên một variant đang bán, còn hàng.
        if ($request->filled('size') || $request->filled('color')) {
            $query->whereHas('variants', function ($variant) use ($request) {
                $variant->sellable()
                    ->when($request->filled('size'), fn ($q) => $q->where('size', $request->string('size')->toString()))
                    ->when($request->filled('color'), fn ($q) => app(CatalogColors::class)->filter($q, $request->string('color')->toString()));
            });
        }

        if ($request->boolean('sale')) {
            $query->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price');
        }

        if ($request->boolean('featured')) {
            $query->featured();
        }

        // Tìm kiếm
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('brand', fn ($brand) => $brand->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$search}%"));
            });
        }

        // Sắp xếp
        $sort = $request->get('sort', 'latest');
        switch ($sort) {
            case 'price_asc':
                $query->orderByRaw('COALESCE(sale_price, price) asc');
                break;
            case 'price_desc':
                $query->orderByRaw('COALESCE(sale_price, price) desc');
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'best_selling':
                $query->withCount('orderItems')->orderByDesc('order_items_count')->latest();
                break;
            default:
                $query->latest();
                break;
        }

        return $query;
    }

    public function show($slug)
    {
        // [CACHE] Trang chi tiết sản phẩm là nơi tốn nhiều truy vấn nhất
        // Cache thông tin danh mục, thương hiệu, ảnh và biến thể theo slug.
        // Cache tự bị xoá (Cache::forget) khi admin sửa/xoá sản phẩm này.
        $cacheKey = CacheService::productDetailKey($slug);

        $cached = Cache::remember($cacheKey, CacheService::TTL_MEDIUM, function () use ($slug) {
            return Product::active()
                ->with([
                    'category',
                    'brand',
                    'images',
                    'variants' => fn ($query) => $query->where('status', true),
                ])
                ->where('slug', $slug)
                ->firstOrFail();
        });
        $product = (clone $cached)->load('reviews.user');

        $relatedProducts = Product::active()
            ->with(['category', 'brand', 'images'])
            ->withAvg('reviews', 'rating')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->latest()
            ->take(4)
            ->get();

        $wishlistProductIds = app(WishlistService::class)->ids(request());

        return view('products.show', compact('product', 'relatedProducts', 'wishlistProductIds'));
    }
}
