@extends('layouts.app')
@section('title', 'Tìm sản phẩm bằng ảnh')
@section('content')
<div class="container page-shell">
    <header class="page-header"><div><h1 class="page-title">Tìm sản phẩm bằng ảnh</h1><p class="page-subtitle">Tìm ảnh trùng hoặc gần giống ảnh trong catalog đang bán của SneakerShop.</p></div></header>
    <form class="panel visual-search-form" method="POST" action="{{ route('products.visual.search') }}" enctype="multipart/form-data" data-image-preview data-submit-lock="Đang tìm sản phẩm…">
        @csrf
        <label for="visual-photo">Chọn ảnh JPEG, PNG hoặc WebP, tối đa 6 MB</label>
        <input class="form-control" type="file" name="photo" id="visual-photo" accept="image/jpeg,image/png,image/webp" required>
        <img class="upload-preview" alt="Ảnh tìm kiếm xem trước" hidden>
        @error('photo')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Tìm sản phẩm tương tự</button>
            <button class="btn btn-secondary" type="button" data-clear-image hidden>Chọn lại ảnh</button>
            <a class="text-link" href="{{ route('products.index') }}">Tìm bằng từ khóa</a>
        </div>
    </form>
    @if(!empty($searchUnavailable))
        <p class="empty-state" role="status">Chưa tìm được bằng ảnh lúc này. Bạn có thể thử lại hoặc tìm bằng từ khóa.</p>
    @endif
    @isset($products)
        <section class="section" aria-label="Kết quả tìm bằng ảnh">
            @if($products->isEmpty())
                <div class="empty-state" role="status"><h2>Không có sản phẩm bạn cần tìm</h2><p>Thử ảnh rõ hơn hoặc tìm bằng từ khóa.</p></div>
            @else
                <div class="section-heading"><h2>Sản phẩm phù hợp</h2></div>
                <div class="product-grid">
                    @foreach($products as $product)
                        <x-product-card :product="$product" :wished="in_array($product->id, $wishlistProductIds)" />
                    @endforeach
                </div>
            @endif
        </section>
    @endisset
</div>
@endsection
