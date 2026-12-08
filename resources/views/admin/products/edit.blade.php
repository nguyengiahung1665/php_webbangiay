@extends('admin.layouts.admin')

@section('title', 'Sửa sản phẩm')

@section('content')
    <div class="page-header">
        <h2>✏️ Sửa sản phẩm</h2>
        <a href="/admin/san-pham" class="btn btn-secondary">← Quay lại</a>
    </div>

    <div class="card">
        <form method="POST" action="/admin/san-pham/{{ $product->id }}/sua" enctype="multipart/form-data" id="product-edit-form" data-unsaved-warning>
            @csrf
            @if($errors->any())
                <div class="alert alert-error" role="alert" data-validation-summary><ul>@foreach($errors->getMessages() as $field => $messages)@foreach($messages as $message)<li data-error-field="{{ $field }}">{{ $message }}</li>@endforeach @endforeach</ul></div>
            @endif
            <input type="hidden" name="variants_present" value="1">

            <div class="form-grid">
                <div class="form-group">
                    <label for="admin-field-name">Tên sản phẩm *</label>
                    <input type="text" id="admin-field-name" name="name" class="form-control" value="{{ old('name', $product->name) }}" required>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="admin-field-category-id">Danh mục *</label>
                        <select id="admin-field-category-id" name="category_id" class="form-control" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id) == $cat->id)>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="admin-field-brand-id">Thương hiệu *</label>
                        <select id="admin-field-brand-id" name="brand_id" class="form-control" required>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}" @selected(old('brand_id', $product->brand_id) == $brand->id)>
                                    {{ $brand->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="admin-field-description">Mô tả</label>
                <textarea id="admin-field-description" name="description" class="form-control"
                    rows="4">{{ old('description', $product->description) }}</textarea>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="admin-field-price">Giá gốc *</label>
                    <input type="number" id="admin-field-price" name="price" class="form-control" value="{{ old('price', $product->price) }}"
                        required min="0">
                </div>
                <div class="form-group">
                    <label for="admin-field-sale-price">Giá khuyến mãi</label>
                    <input type="number" id="admin-field-sale-price" name="sale_price" class="form-control"
                        value="{{ old('sale_price', $product->sale_price) }}" min="0">
                </div>
            </div>

            <div class="form-group">
                <label for="admin-field-thumbnail">Ảnh đại diện</label>
                @if($product->thumbnail_url)
                    <div style="margin-bottom: 8px;">
                        <img src="{{ $product->thumbnail_url }}" alt="Current thumbnail" data-product-image data-fallback-src="{{ asset('images/product-placeholder.svg') }}"
                            style="width: 100px; height: 100px; object-fit: contain; background:#f5f5f5; border-radius: 8px; border: 1px solid #e0e0e0;">
                    </div>
                @endif
                <input type="file" id="admin-field-thumbnail" name="thumbnail" class="form-control" accept="image/*">
                <small style="color: #999;">Chọn file ảnh mới nếu muốn thay đổi (JPEG, PNG, JPG, GIF, WebP, tối đa
                    2MB).</small>
                @error('thumbnail') <small class="field-error" role="alert">{{ $message }}</small> @enderror
            </div>

            <div style="display: flex; gap: 20px; margin-bottom: 16px;">
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="hidden" name="status" value="0">
                    <input type="checkbox" name="status" value="1" @checked(old('status', $product->status))> Hiển thị
                </label>
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" name="featured" value="1" @checked(old('featured', $product->featured))> Nổi bật
                </label>
            </div>

            <hr style="margin: 20px 0;">

            <h3 class="admin-section-title">Biến thể sản phẩm</h3>
            <p style="font-size: 13px; color: #999; margin-bottom: 8px;">
                Mỗi dòng là 1 tổ hợp size + màu cụ thể với số lượng tồn kho riêng của tổ hợp đó.
                Có thể để trống Size hoặc Màu nếu sản phẩm không phân loại theo chiều đó.
            </p>
            @include('admin.products.variant-fields')
            <p style="font-size: 13px; color: #999; margin-top: 6px;">Xóa hết dòng (để trống) và bấm "Cập nhật" sẽ ngừng bán toàn bộ biến thể của sản phẩm, giữ lịch sử đơn hàng.</p>

            <hr style="margin: 20px 0;">

            <h4 style="margin-bottom: 16px;">🖼️ Thêm ảnh gallery (upload nhiều file)</h4>
            <input type="file" name="images[]" aria-label="Ảnh bổ sung" class="form-control" accept="image/*" multiple style="padding: 8px;">
            <small style="color: #999;">Ảnh mới sẽ được thêm vào, không xóa ảnh cũ (tối đa 2MB mỗi file).</small>
            @error('images.*') <small class="field-error" role="alert">{{ $message }}</small> @enderror

            @if($product->images->count())
                <h5 style="margin: 16px 0 8px;">Ảnh hiện tại (tick để xóa)</h5>
                <div style="display: flex; flex-wrap: wrap; gap: 12px;">
                    @foreach($product->images as $image)
                        <label style="text-align: center; cursor: pointer;">
                            <img src="{{ $image->image_url }}" alt="Ảnh gallery {{ $loop->iteration }}" data-product-image data-fallback-src="{{ asset('images/product-placeholder.svg') }}"
                                style="width: 80px; height: 80px; object-fit: contain; background:#f5f5f5; border-radius: 6px; border: 1px solid #e0e0e0; display: block; margin-bottom: 4px;">
                            <input type="checkbox" name="delete_images[]" value="{{ $image->id }}"> Xóa
                        </label>
                    @endforeach
                </div>
            @endif

            <div style="margin-top: 24px;">
                <button type="submit" class="btn btn-primary">Cập nhật</button>
                <a href="/admin/san-pham" class="btn btn-secondary" data-cancel-form="product-edit-form">Hủy</a>
            </div>
        </form>
    </div>


@endsection
