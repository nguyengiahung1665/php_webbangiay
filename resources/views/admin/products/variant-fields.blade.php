@php
    $editing = isset($product);
    $colorPalette = app(\App\Services\CatalogColors::class)->adminPalette();
    $defaultRows = $editing ? $product->variants->map(fn ($item) => $item->only(['id', 'sku', 'size', 'color_name', 'color_code', 'stock', 'price', 'sale_price', 'status']) + ['stock_original' => $item->stock])->all() : [];
    $existingSkus = collect($defaultRows)->pluck('sku', 'id');
    $variantRows = old('variants_present') ? old('variants', []) : ($defaultRows ?: [[]]);
@endphp
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-product-variants.css') }}?v=1">
@endpush

<section class="variant-editor" aria-label="Danh sách biến thể">
    <p class="variant-intro">SKU được cấp khi lưu. Gõ tên màu để chọn nhanh, hoặc bấm ô màu để chọn sắc độ khác.</p>
    <div class="variant-column-header" aria-hidden="true">
        <span>SKU</span><span>Kích cỡ</span><span>Tên màu</span><span>Ô màu</span><span>Tồn kho</span><span>Giá bán</span><span>Giá giảm</span><span></span>
    </div>
<div id="variants-wrapper">
    @foreach($variantRows as $i => $row)
        @include('admin.products.variant-row', ['i' => $i, 'row' => $row])
    @endforeach
</div>
<template id="variant-row-template">
    @include('admin.products.variant-row', ['i' => '__INDEX__', 'row' => []])
</template>
<div class="variant-toolbar"><button type="button" class="btn btn-sm btn-secondary" onclick="addVariant()">+ Thêm biến thể</button></div>
<details class="variant-bulk-panel">
    <summary>Tạo nhanh nhiều size/màu</summary>
    <div class="form-grid" id="variant-bulk">
        <label>Size (ngăn bằng dấu phẩy) <input class="form-control" data-sizes placeholder="39, 40, 41" list="catalog-sizes"></label>
        <label>Màu (ngăn bằng dấu phẩy) <input class="form-control" data-colors placeholder="Đen, Trắng" list="catalog-colors"></label>
        <label>Giá mặc định <input class="form-control" data-price type="number" min="0" max="999999999999" step="1" placeholder="Dùng giá sản phẩm nếu bỏ trống"></label>
        <button type="button" class="btn btn-secondary" data-generate>Tạo bảng size/màu</button>
        <p data-result role="status">SKU được cấp khi lưu. Số tồn ban đầu là 0.</p>
    </div>
</details>
<datalist id="catalog-sizes">@foreach(($variantSizes ?? []) as $size)<option value="{{ $size }}">@endforeach</datalist>
<datalist id="catalog-colors">@foreach(collect($colorPalette)->map(fn ($entry) => $entry[1][0])->merge($variantColors ?? [])->unique() as $color)<option value="{{ $color }}">@endforeach</datalist>
<script type="application/json" id="variant-color-palette">@json($colorPalette)</script>
@if($editing)
<p class="variant-stock-note">Hàng mới về nên dùng <a href="{{ route('admin.stock-receipts.index') }}">Nhập kho</a>. Không sửa tồn trực tiếp để ghi nhận một lô hàng.</p>
@endif
</section>
<script src="{{ asset('js/admin-product-variants.js') }}?v=4"></script>
