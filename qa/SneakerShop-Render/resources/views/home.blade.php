@extends('layouts.app')

@section('title', 'Giày thể thao chính hãng')

@section('content')
@php
    $heroProduct = $trendingProducts->concat($bestSellerProducts)->concat($featuredProducts)
        ->first(fn ($product) => str_starts_with($product->thumbnail_url, asset('storage').'/'));
    $featuredOnHome = $featuredProducts->take(4);
    $newOnHome = $newProducts->whereNotIn('id', $featuredOnHome->pluck('id'))->take(4);
    $saleOnHome = $saleProducts->whereNotIn('id', $featuredOnHome->concat($newOnHome)->pluck('id'))->take(4);
    $bestOnHome = $bestSellerProducts->whereNotIn('id', $featuredOnHome->concat($newOnHome)->concat($saleOnHome)->pluck('id'))->take(4);
@endphp
<section class="hero">
    <div class="container hero__grid">
        <div class="hero__content">
            <h1>BƯỚC RA.<br><span>BỨT PHÁ.</span></h1>
            <p class="hero__lead">Tìm đôi giày phù hợp để chạy bộ, chơi thể thao hoặc mang hằng ngày.</p>
            <div class="hero__actions">
                <a href="{{ route('products.index') }}" class="btn btn-primary btn-lg">Mua sắm ngay <x-icon name="arrow-right" /></a>
                @if($saleProducts->isNotEmpty())
                    <a href="{{ route('products.index', ['sale' => 1]) }}" class="btn btn-outline btn-lg">Xem Sale</a>
                @endif
            </div>
        </div>
        @if($heroProduct)
            <a class="hero-product" href="{{ route('products.show', $heroProduct->slug) }}">
                <img src="{{ $heroProduct->thumbnail_url }}" alt="" fetchpriority="high" data-product-image
                     data-fallback-src="{{ asset('images/product-placeholder.svg') }}">
                <span>{{ $heroProduct->name }} <x-icon name="arrow-right" size="17" /></span>
            </a>
        @else
            <div class="hero-visual" aria-hidden="true">
                <div class="hero-visual__ring"></div>
                <svg class="hero-visual__shoe" viewBox="0 0 720 410" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M70 275c90 3 177-56 226-164 12-27 48-32 67-9 58 69 113 117 225 143 67 16 100 61 83 104-14 36-55 54-113 54H151c-68 0-116-38-112-82 2-24 13-43 31-46Z" />
                    <path d="M249 210c51 46 105 72 169 85M305 145c48 51 99 82 162 100M405 196l62 49M126 331h521" stroke="#E94560" stroke-width="17" stroke-linecap="round" />
                    <path d="M253 206 177 99M324 157l-49-77M401 200l-31-82" stroke="#D4D4D4" stroke-width="13" stroke-linecap="round" />
                </svg>
            </div>
        @endif
    </div>
</section>

<section class="benefit-strip" aria-label="Dịch vụ mua sắm">
    <div class="container benefit-grid">
        <div class="benefit"><x-icon name="truck" size="24" /><div><strong>Miễn phí giao hàng</strong><span>Đơn hàng từ 500.000₫</span></div></div>
        <div class="benefit"><x-icon name="package" size="24" /><div><strong>Thanh toán khi nhận hàng</strong><span>Thanh toán bằng COD</span></div></div>
        <a href="{{ route('support.index') }}" class="benefit"><x-icon name="mail" size="24" /><div><strong>Hỗ trợ mua sắm</strong><span>Chat với cửa hàng</span></div></a>
    </div>
</section>

@if($categories->isNotEmpty())
<section class="section">
    <div class="container">
        <div class="section-heading"><h2>Danh mục nổi bật</h2><a href="{{ route('products.index') }}" class="text-link">Xem sản phẩm <x-icon name="arrow-right" size="17" /></a></div>
        <div class="category-grid">
            @foreach($categories->take(4) as $category)
                <a href="{{ route('category.products', $category->slug) }}" class="category-card"><h3>{{ $category->name }}</h3><x-icon name="arrow-right" size="18" /></a>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($featuredOnHome->isNotEmpty() || $newOnHome->isNotEmpty() || $saleOnHome->isNotEmpty() || $bestOnHome->isNotEmpty())
    @foreach([
        ['Sản phẩm nổi bật', $featuredOnHome, ['featured' => 1]],
        ['Mới lên kệ', $newOnHome, ['sort' => 'latest']],
        ['Sản phẩm đang sale', $saleOnHome, ['sale' => 1]],
        ['Bán chạy nhất', $bestOnHome, ['sort' => 'best_selling']],
    ] as [$label, $items, $filters])
        @if($items->isNotEmpty())
            <section class="section @if($loop->odd) section--surface @endif">
                <div class="container">
                    <div class="section-heading"><h2>{{ $label }}</h2><a href="{{ route('products.index', $filters) }}" class="text-link" aria-label="Xem tất cả {{ mb_strtolower($label) }}">Xem tất cả <x-icon name="arrow-right" size="17" /></a></div>
                    <div class="product-grid">
                        @foreach($items as $product)<x-product-card :product="$product" :wished="in_array($product->id, $wishlistProductIds)" />@endforeach
                    </div>
                </div>
            </section>
        @endif
    @endforeach
@else
    <section class="container section"><div class="empty-state"><h2>Sản phẩm đang được cập nhật</h2><p>Vui lòng quay lại sau.</p></div></section>
@endif

@if($brands->isNotEmpty())
<section class="section">
    <div class="container">
        <div class="section-heading"><h2>Thương hiệu</h2></div>
        <div class="brand-grid">
            @foreach($brands->take(10) as $brand)
                <a href="{{ route('brand.products', $brand->slug) }}" class="brand-card"><strong>{{ $brand->name }}</strong></a>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="section">
    <div class="container newsletter">
        <div><h2>Thông tin bộ sưu tập và ưu đãi</h2><p>Liên hệ qua email để đăng ký nhận tin.</p></div>
        <a href="mailto:info@webanhang.com?subject=Đăng ký nhận tin SneakerShop" class="btn btn-primary">Đăng ký nhận tin <x-icon name="mail" /></a>
    </div>
</section>
@endsection
