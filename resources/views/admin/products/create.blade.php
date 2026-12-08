@extends('admin.layouts.admin')

@section('title', 'Thêm sản phẩm')

@section('content')
    <div class="page-header">
        <h2>➕ Thêm sản phẩm</h2>
        <a href="/admin/san-pham" class="btn btn-secondary">← Quay lại</a>
    </div>

    <div class="card">
        <form method="POST" action="/admin/san-pham" enctype="multipart/form-data" id="product-form" data-unsaved-warning>
            @csrf
            @if($errors->any())
                <div class="alert alert-error" role="alert" data-validation-summary><ul>@foreach($errors->getMessages() as $field => $messages)@foreach($messages as $message)<li data-error-field="{{ $field }}">{{ $message }}</li>@endforeach @endforeach</ul></div>
            @endif
            <input type="hidden" name="variants_present" value="1">

            <div class="form-grid">
                <div class="form-group">
                    <label for="admin-field-name">Tên sản phẩm *</label>
                    <input type="text" id="admin-field-name" name="name" class="form-control" value="{{ old('name') }}" required>
                    @error('name') <small class="field-error" role="alert">{{ $message }}</small> @enderror
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="admin-field-category-id">Danh mục *</label>
                        <select id="admin-field-category-id" name="category_id" class="form-control" required>
                            <option value="">— Chọn —</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="admin-field-brand-id">Thương hiệu *</label>
                        <select id="admin-field-brand-id" name="brand_id" class="form-control" required>
                            <option value="">— Chọn —</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}" @selected(old('brand_id') == $brand->id)>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="admin-field-description">Mô tả</label>
                <textarea id="admin-field-description" name="description" class="form-control" rows="4">{{ old('description') }}</textarea>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="admin-field-price">Giá gốc *</label>
                    <input type="number" id="admin-field-price" name="price" class="form-control" value="{{ old('price') }}" required min="0">
                </div>
                <div class="form-group">
                    <label for="admin-field-sale-price">Giá khuyến mãi</label>
                    <input type="number" id="admin-field-sale-price" name="sale_price" class="form-control" value="{{ old('sale_price') }}" min="0">
                </div>
            </div>

            <div class="form-group">
                <label for="admin-field-thumbnail">Ảnh đại diện</label>
                <input type="file" id="admin-field-thumbnail" name="thumbnail" class="form-control" accept="image/*">
                <small style="color: #999;">Chọn file ảnh (JPEG, PNG, JPG, GIF, WebP, tối đa 2MB).</small>
                @error('thumbnail') <small class="field-error" role="alert">{{ $message }}</small> @enderror
            </div>

            <div style="display: flex; gap: 20px; margin-bottom: 16px;">
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="hidden" name="status" value="0">
                    <input type="checkbox" name="status" value="1" @checked(old('status', true))> Hiển thị
                </label>
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" name="featured" value="1" @checked(old('featured', false))> Nổi bật
                </label>
            </div>

            <hr style="margin: 20px 0;">

            <h3 class="admin-section-title">Biến thể sản phẩm</h3>
            <p style="font-size: 13px; color: #999; margin-bottom: 8px;">
                Mỗi dòng là 1 tổ hợp size + màu cụ thể với số lượng tồn kho riêng của tổ hợp đó.
                Có thể để trống Size hoặc Màu nếu sản phẩm không phân loại theo chiều đó.
            </p>
            @include('admin.products.variant-fields')

            <hr style="margin: 20px 0;">

            <h3 class="admin-section-title">Ảnh bổ sung</h3>
            <div id="images-wrapper">
                <div class="image-row" style="margin-bottom: 8px;">
                    <input type="file" name="images[]" aria-label="Ảnh bổ sung" class="form-control" accept="image/*" multiple style="padding: 8px;">
                </div>
            </div>
            <small style="color: #999;">Có thể chọn nhiều file cùng lúc (JPEG, PNG, JPG, GIF, WebP, tối đa 2MB mỗi
                file).</small>
            <small style="color: #e94560; display: block; margin-top: 6px;">Lưu ý: dữ liệu form được tự động lưu khi
                trang bị load lại, nhưng ảnh cần chọn lại sau khi load lại trang.</small>
            @error('images.*') <small class="field-error" role="alert">{{ $message }}</small> @enderror

            <div style="margin-top: 24px;">
                <button type="submit" class="btn btn-primary">Lưu sản phẩm</button>
                <a href="/admin/san-pham" class="btn btn-secondary" data-cancel-form="product-form">Hủy</a>
                <button type="button" class="btn btn-sm btn-secondary"
                    onclick="clearDraft()">🗑️ Xóa dữ liệu nháp</button>
            </div>
        </form>
    </div>

    <script src="{{ asset('js/admin-form-draft.js') }}"></script>
    <script>
        function clearDraft() {
            ConfirmModal.open({
                title: 'Xóa dữ liệu đã nhập',
                message: 'Bạn có chắc muốn xóa toàn bộ dữ liệu đã nhập trong form này?',
                confirmText: 'Xóa dữ liệu',
                type: 'danger',
                onConfirm: () => {
                    if (window.AdminFormDraft) AdminFormDraft.clear('product');
                    document.getElementById('product-form').reset();
                }
            });
        }

        const productForm = document.getElementById('product-form');
        const hasServerInput = @json((bool) old('variants_present'));
        if (productForm && window.AdminFormDraft) {
            AdminFormDraft.autoSave(productForm, 'product', function (form, key) {
                if (hasServerInput) return;
                var data = AdminFormDraft.get(key);
                if (!data) return;

                // Khôi phục các trường thường (text, select, checkbox)
                AdminFormDraft.restore(form, key);

                const ids = new Set(Object.keys(data).map(name => name.match(/^variants\[(\d+)\]/)?.[1]).filter(index => index !== undefined));
                const existing = Array.from(document.querySelectorAll('#variants-wrapper .variant-row'));
                if (ids.size) {
                    for (const row of existing) {
                        if (!ids.has(row.dataset.index)) row.remove();
                    }
                    for (const index of ids) {
                        if (!existing.some(row => row.dataset.index === index)) makeProductVariantRow(Number(index));
                    }
                }
                AdminFormDraft.restore(form, key);
                refreshProductVariantColors();
            });
        }
    </script>
@endsection
