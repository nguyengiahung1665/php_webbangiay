@extends('layouts.app')

@section('title', request('sale') ? 'Sản phẩm Sale' : 'Sản phẩm')

@section('content')
@php
    $catalogUrl = fn (array $changes) => route('products.index', array_filter(array_replace($filters, $changes), fn ($value) => $value !== null));
@endphp
<div class="container page-shell">
    <ul class="breadcrumb"><li><a href="{{ route('home') }}">Trang chủ</a></li><li>{{ request('sale') ? 'Sale' : 'Sản phẩm' }}</li></ul>

    <header class="page-header">
        <div>
            <p class="eyebrow">Bộ sưu tập</p>
            <h1 class="page-title">{{ request('sale') ? 'SALE' : 'TẤT CẢ SẢN PHẨM' }}</h1>
            @if(request('search'))<p class="page-subtitle">Kết quả cho “{{ request('search') }}”</p>@endif
        </div>
    </header>

    @php
        $selected = array_filter([
            'category' => $categories->firstWhere('slug', request('category'))?->name,
            'brand' => $brands->firstWhere('slug', request('brand'))?->name,
            'size' => request('size') ? 'Size '.request('size') : null,
            'color' => request('color') ? ($colors->firstWhere('value', request('color'))['label'] ?? request('color')) : null,
            'sale' => request()->boolean('sale') ? 'Giảm giá' : null,
        ]);
    @endphp
    @if($selected)
        <div class="catalog-selections" aria-label="Bộ lọc đang áp dụng">
            @foreach($selected as $name => $label)
                <a class="filter-link is-active" href="{{ $catalogUrl([$name => null]) }}" aria-label="Bỏ lọc {{ $label }}">
                    <span>{{ $label }}</span><x-icon name="close" size="14" />
                </a>
            @endforeach
        </div>
    @endif
    <div class="catalog-layout">
        <aside class="catalog-sidebar" id="catalog-filters" data-catalog-filters aria-labelledby="catalog-filter-title">
            <div class="filter-head">
                <h2 id="catalog-filter-title">Bộ lọc</h2>
                <a href="{{ route('products.index') }}" class="filter-clear">Xóa tất cả</a>
                <button type="button" class="icon-button filter-mobile-button" data-filter-close aria-label="Đóng bộ lọc"><x-icon name="close" /></button>
            </div>

            <form action="{{ route('products.index') }}" method="GET">
                @foreach($filters as $name => $value)
                    @unless(in_array($name, ['min_price', 'max_price', 'sale'], true))
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endunless
                @endforeach

                <details class="filter-group {{ request('category') ? 'has-selection' : '' }}" @if(request('category')) open @endif>
                    <summary>Danh mục <x-icon name="chevron-down" size="15" /></summary>
                    <div class="filter-links">
                        <a href="{{ $catalogUrl(['category' => null]) }}" class="filter-link {{ request('category') ? '' : 'is-active' }}">Tất cả</a>
                        @foreach($categories as $category)
                            <a href="{{ $catalogUrl(['category' => $category->slug]) }}" class="filter-link {{ request('category') === $category->slug ? 'is-active' : '' }}">{{ $category->name }}</a>
                        @endforeach
                    </div>
                </details>

                <details class="filter-group {{ request('brand') ? 'has-selection' : '' }}" @if(request('brand')) open @endif>
                    <summary>Thương hiệu <x-icon name="chevron-down" size="15" /></summary>
                    <div class="filter-links">
                        <a href="{{ $catalogUrl(['brand' => null]) }}" class="filter-link {{ request('brand') ? '' : 'is-active' }}">Tất cả</a>
                        @foreach($brands as $brand)
                            <a href="{{ $catalogUrl(['brand' => $brand->slug]) }}" class="filter-link {{ request('brand') === $brand->slug ? 'is-active' : '' }}">{{ $brand->name }}</a>
                        @endforeach
                    </div>
                </details>

                @if($sizes->isNotEmpty())
                <details class="filter-group {{ request('size') ? 'has-selection' : '' }}" @if(request('size')) open @endif>
                    <summary>Kích cỡ <x-icon name="chevron-down" size="15" /></summary>
                    <div class="filter-chips">
                        @foreach($sizes as $size)<a href="{{ $catalogUrl(['size' => request('size') === $size ? null : $size]) }}" class="filter-chip {{ request('size') === $size ? 'is-active' : '' }}">{{ $size }}</a>@endforeach
                    </div>
                </details>
                @endif

                @if($colors->isNotEmpty())
                <details class="filter-group {{ request('color') ? 'has-selection' : '' }}" @if(request('color')) open @endif>
                    <summary>Màu sắc <x-icon name="chevron-down" size="15" /></summary>
                    <div class="filter-links">
                        @foreach($colors as $color)
                            <a href="{{ $catalogUrl(['color' => request('color') === $color['value'] ? null : $color['value']]) }}" class="filter-link {{ request('color') === $color['value'] ? 'is-active' : '' }}"><span><i class="color-dot" style="background:{{ $color['swatch'] }}"></i>{{ $color['label'] }}</span></a>
                        @endforeach
                    </div>
                </details>
                @endif

                <details class="filter-group {{ request()->anyFilled(['min_price', 'max_price']) ? 'has-selection' : '' }}" @if(request()->anyFilled(['min_price', 'max_price'])) open @endif>
                    <summary>Khoảng giá <x-icon name="chevron-down" size="15" /></summary>
                    <div class="price-inputs">
                        <input type="number" name="min_price" min="0" class="form-control" placeholder="Từ" value="{{ request('min_price') }}" aria-label="Giá thấp nhất">
                        <input type="number" name="max_price" min="0" class="form-control" placeholder="Đến" value="{{ request('max_price') }}" aria-label="Giá cao nhất">
                    </div>
                </details>
                <details class="filter-group {{ request()->boolean('sale') ? 'has-selection' : '' }}" @if(request()->boolean('sale')) open @endif>
                    <summary>Sản phẩm giảm giá <x-icon name="chevron-down" size="15" /></summary>
                    <label><input type="checkbox" name="sale" value="1" @checked(request()->boolean('sale'))> Chỉ xem sản phẩm giảm giá</label>
                </details>
                <div class="catalog-filter-actions"><button type="submit" class="btn btn-primary btn-block">Áp dụng</button></div>
            </form>
        </aside>
        <div class="catalog-backdrop" hidden></div>

        <div class="catalog-results">
            <div class="catalog-toolbar">
                <button type="button" class="btn btn-secondary btn-sm filter-mobile-button" data-filter-open aria-controls="catalog-filters" aria-expanded="false"><x-icon name="filter" size="17" /> Bộ lọc</button>
                <span class="catalog-count"><strong>{{ $products->total() }}</strong> sản phẩm</span>
                <div class="catalog-sort">
                    <label for="catalog-sort">Sắp xếp</label>
                    <select id="catalog-sort" data-navigate-select>
                        <option value="{{ $catalogUrl(['sort' => 'latest']) }}" @selected(request('sort', 'latest') === 'latest')>Mới nhất</option>
                        <option value="{{ $catalogUrl(['sort' => 'price_asc']) }}" @selected(request('sort') === 'price_asc')>Giá thấp đến cao</option>
                        <option value="{{ $catalogUrl(['sort' => 'price_desc']) }}" @selected(request('sort') === 'price_desc')>Giá cao đến thấp</option>
                        <option value="{{ $catalogUrl(['sort' => 'best_selling']) }}" @selected(request('sort') === 'best_selling')>Bán chạy</option>
                        <option value="{{ $catalogUrl(['sort' => 'name_asc']) }}" @selected(request('sort') === 'name_asc')>Tên A–Z</option>
                    </select>
                </div>
            </div>

            @if($products->isNotEmpty())
                <div class="product-grid">
                    @foreach($products as $product)<x-product-card :product="$product" :wished="in_array($product->id, $wishlistProductIds)" />@endforeach
                </div>
                {{ $products->links('partials.pagination') }}
            @else
                <div class="empty-state"><div class="empty-state__icon"><x-icon name="search" size="30" /></div><h2>Không tìm thấy sản phẩm</h2><p>Hãy thử thay đổi từ khóa hoặc bỏ bớt một vài bộ lọc.</p><a href="{{ route('products.index') }}" class="btn btn-primary">Xem tất cả sản phẩm</a></div>
            @endif
        </div>
    </div>
</div>
@endsection
