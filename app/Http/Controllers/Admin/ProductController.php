<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CacheService;
use App\Services\ActivityJournal;
use App\Services\ProductService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function __construct(private ProductService $productService) {}

    public function index(Request $request)
    {
        $query = Product::with(['category', 'brand']);

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->latest()->paginate(10)->withQueryString();
        $categories = Category::active()->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::active()->get();
        $brands = Brand::active()->get();

        return view('admin.products.create', compact('categories', 'brands') + $this->variantOptions());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0|max:999999999999',
            'sale_price' => 'nullable|numeric|min:0|max:999999999999|lt:price',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'status' => 'boolean',
            'featured' => 'boolean',
            'variants' => 'nullable|array',
            'variants.*.sku' => 'nullable|string|max:100|distinct:ignore_case|unique:product_variants,sku',
            'variants.*.size' => 'nullable|string',
            'variants.*.color_name' => 'nullable|string',
            'variants.*.color_code' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'variants.*.stock' => 'required|integer|min:0',
            'variants.*.price' => 'required|numeric|min:0|max:999999999999',
            'variants.*.sale_price' => 'nullable|numeric|min:0|max:999999999999|lte:variants.*.price',
            'variants.*.status' => 'nullable|boolean',
            'images' => 'nullable|array',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $suffix = '-'.now()->timestamp;
        $data['slug'] = rtrim(Str::substr(Str::slug($data['name']), 0, 255 - strlen($suffix)), '-').$suffix;
        $data['status'] = $request->boolean('status', true);
        $data['featured'] = $request->boolean('featured', false);

        try {
            $product = $this->persist($request, $data);
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->getMessage(), 'products_slug_unique')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['name' => ['Tên này vừa được sử dụng. Vui lòng kiểm tra danh sách sản phẩm.']]);
        }

        // [CACHE] Sản phẩm mới có thể xuất hiện ở trang chủ/danh sách -> xoá cache liên quan.
        CacheService::forgetProduct($product->slug);

        return redirect('/admin/san-pham')->with('success', 'Thêm sản phẩm thành công!');
    }

    public function edit($id)
    {
        $product = Product::with(['variants', 'images'])->findOrFail($id);
        $categories = Category::active()->get();
        $brands = Brand::active()->get();

        return view('admin.products.edit', compact('product', 'categories', 'brands') + $this->variantOptions());
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0|max:999999999999',
            'sale_price' => 'nullable|numeric|min:0|max:999999999999|lt:price',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'status' => 'boolean',
            'featured' => 'boolean',
            'variants' => 'nullable|array',
            'variants.*.id' => 'nullable|integer|distinct',
            'variants.*.stock_original' => 'nullable|integer|min:0|max:4294967295',
            'variants.*.sku' => 'nullable|string|max:100|distinct:ignore_case',
            'variants.*.size' => 'nullable|string',
            'variants.*.color_name' => 'nullable|string',
            'variants.*.color_code' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'variants.*.stock' => 'required|integer|min:0',
            'variants.*.price' => 'required|numeric|min:0|max:999999999999',
            'variants.*.sale_price' => 'nullable|numeric|min:0|max:999999999999|lte:variants.*.price',
            'variants.*.status' => 'nullable|boolean',
            'images' => 'nullable|array',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'delete_images' => 'nullable|array',
            'delete_images.*' => 'integer|exists:product_images,id',
        ]);

        $data['status'] = $request->boolean('status', true);
        $data['featured'] = $request->boolean('featured', false);

        $this->persist($request, $data, $product);

        // [CACHE] Xoá cache chi tiết sản phẩm này + cache trang chủ/danh sách
        // vì giá/tên/trạng thái/size/màu có thể vừa đổi.
        CacheService::forgetProduct($product->slug);

        return redirect('/admin/san-pham')->with('success', 'Cập nhật sản phẩm thành công!');
    }

    public function destroy(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $slug = $product->slug;
        DB::transaction(function () use ($request, $product) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $before = $this->auditProduct($locked);
            $this->productService->deactivate($locked);
            app(\App\Services\VisualCatalogIndex::class)->remove($locked->id);
            app(ActivityJournal::class)->audit($request->user(), 'product_removed', 'product', $locked->id, [
                'before' => $before, 'after' => $this->auditProduct($locked),
            ]);
        });

        CacheService::forgetProduct($slug);

        return back()->with('success', 'Xóa sản phẩm thành công!');
    }

    private function variantOptions(): array
    {
        return [
            'variantSizes' => ProductVariant::whereNotNull('size')->distinct()->orderBy('size')->limit(100)->pluck('size'),
            'variantColors' => ProductVariant::whereNotNull('color_name')->distinct()->orderBy('color_name')->limit(100)->pluck('color_name'),
        ];
    }

    private function auditProduct(Product $product): array
    {
        return $product->only(['price', 'sale_price', 'status', 'category_id', 'brand_id']) + [
            'variants' => $product->variants()->orderBy('id')->get(['id', 'status', 'price', 'sale_price', 'stock'])->toArray(),
        ];
    }

    private function persist(Request $request, array $data, ?Product $product = null): Product
    {
        $newFiles = [];
        $oldFiles = [];
        try {
            $product = DB::transaction(function () use ($request, $data, $product, &$newFiles, &$oldFiles) {
                if ($product) {
                    $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
                }
                $before = $product ? $this->auditProduct($product) : null;
                $values = collect($data)->except(['variants', 'images', 'delete_images', 'thumbnail'])->all();
                if ($request->hasFile('thumbnail')) {
                    $path = $request->file('thumbnail')->store('products', 'public');
                    if (! $path) {
                        throw new \RuntimeException('Không thể lưu ảnh.');
                    }
                    $newFiles[] = $path;
                    if ($product?->thumbnail) {
                        $oldFiles[] = $product->thumbnail;
                    }
                    $values['thumbnail'] = $path;
                }
                if ($product) {
                    $product->update($values);
                } else {
                    $product = Product::create($values);
                }
                if (array_key_exists('variants', $data) || $request->boolean('variants_present')) {
                    $this->productService->syncVariants($product, $data['variants'] ?? []);
                }
                foreach ($product->images()->whereIn('id', $data['delete_images'] ?? [])->get() as $image) {
                    $oldFiles[] = $image->image;
                    $image->delete();
                }
                $max = (int) $product->images()->max('sort_order');
                foreach ($request->file('images', []) as $file) {
                    $path = $file->store('products', 'public');
                    if (! $path) {
                        throw new \RuntimeException('Không thể lưu ảnh.');
                    }
                    $newFiles[] = $path;
                    $product->images()->create(['image' => $path, 'sort_order' => ++$max]);
                }
                app(\App\Services\VisualCatalogIndex::class)->sync($product);
                $after = $this->auditProduct($product);
                app(ActivityJournal::class)->audit($request->user(), $before ? 'product_updated' : 'product_created',
                    'product', $product->id, $before !== $after ? ['before' => $before, 'after' => $after] : []);
                DB::afterCommit(function () use (&$oldFiles) {
                    foreach ($oldFiles as $path) {
                        if ($path && ! filter_var($path, FILTER_VALIDATE_URL)) {
                            try {
                                Storage::disk('public')->delete($path);
                            } catch (\Throwable $e) {
                                report($e);
                            }
                        }
                    }
                });

                return $product;
            });
        } catch (\Throwable $e) {
            foreach ($newFiles as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }

        return $product;
    }
}
