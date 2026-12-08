<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Services\CacheService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BrandController extends Controller
{
    public function index()
    {
        $brands = Brand::latest()->paginate(10);
        return view('admin.brands.index', compact('brands'));
    }

    public function create()
    {
        return view('admin.brands.create');
    }

    public function store(Request $request)
    {
        $this->persist($request, new Brand);

        CacheService::forgetBrands();

        return redirect('/admin/thuong-hieu')->with('success', 'Thêm thương hiệu thành công!');
    }

    public function edit($id)
    {
        $brand = Brand::findOrFail($id);
        return view('admin.brands.edit', compact('brand'));
    }

    public function update(Request $request, $id)
    {
        $brand = Brand::findOrFail($id);

        $this->persist($request, $brand);

        CacheService::forgetBrands();

        return redirect('/admin/thuong-hieu')->with('success', 'Cập nhật thương hiệu thành công!');
    }

    public function destroy($id)
    {
        $brand = Brand::findOrFail($id);
        if ($brand->products()->withTrashed()->exists()) {
            return back()->with('error', 'Không thể xóa thương hiệu có sản phẩm!');
        }
        $brand->delete();

        CacheService::forgetBrands();

        return back()->with('success', 'Xóa thương hiệu thành công!');
    }

    private function persist(Request $request, Brand $brand): void
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'status' => 'boolean',
        ]);

        $data['slug'] = Str::slug($data['name']);
        $data['status'] = $request->boolean('status', true);

        try {
            $brand->fill($data)->save();
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'name' => ['Đường dẫn từ tên thương hiệu này đã được sử dụng.'],
            ]);
        }
    }
}
