<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="app-user-logged-in" content="{{ auth()->check() ? '1' : '0' }}">
    <meta name="app-user-is-admin" content="{{ auth()->user()?->is_admin ? '1' : '0' }}">
    <title>@yield('title', 'Dashboard') — Admin SneakerShop</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <link rel="stylesheet" href="{{ asset('css/ui-audit.css') }}">
    @stack('styles')
</head>
<body class="admin-shell">
    <a href="#main-content" class="skip-link">Chuyển đến nội dung chính</a>
    <aside class="sidebar" id="admin-navigation" data-admin-nav aria-labelledby="admin-navigation-title">
        <div class="admin-nav-head">
            <a href="{{ route('admin.dashboard') }}" id="admin-navigation-title" class="brand-logo brand-logo--light" aria-label="SneakerShop · Quản trị">SNEAKER<span>SHOP</span></a>
            <button type="button" class="icon-button admin-nav-toggle" data-admin-nav-close aria-label="Đóng menu quản trị"><x-icon name="close" /></button>
        </div>
        <nav aria-label="Quản trị">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><x-icon name="grid" /> <span>Dashboard</span></a>
            <a href="{{ route('admin.stock-receipts.index') }}" class="{{ request()->routeIs('admin.stock-receipts.*') ? 'active' : '' }}"><x-icon name="package" /> <span>Nhập kho</span></a>
            <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}"><x-icon name="package" /> <span>Sản phẩm</span></a>
            <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}"><x-icon name="filter" /> <span>Danh mục</span></a>
            <a href="{{ route('admin.brands.index') }}" class="{{ request()->routeIs('admin.brands.*') ? 'active' : '' }}"><x-icon name="star" /> <span>Thương hiệu</span></a>
            <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}"><x-icon name="bag" /> <span>Đơn hàng</span></a>
            <a href="{{ route('admin.journal') }}"><x-icon name="list" /> <span>Nhật ký hoạt động</span></a>
            <a href="{{ route('admin.promotions.index') }}"><x-icon name="tag" /> <span>Khuyến mãi</span></a>
            <a href="{{ route('admin.loyalty.index') }}"><x-icon name="heart" /> <span>Khách hàng thân thiết</span></a>
            <a href="{{ route('admin.support.inbox') }}" class="{{ request()->routeIs('admin.support.*') ? 'active' : '' }}"><x-icon name="mail" /> <span>Hỗ trợ</span></a>
            <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}"><x-icon name="user" /> <span>Người dùng</span></a>
            <hr>
            <a href="{{ route('home') }}"><x-icon name="home" /> <span>Về cửa hàng</span></a>
            <form action="{{ route('logout') }}" method="POST">@csrf<button type="submit" class="btn btn-secondary btn-block"><span>Đăng xuất</span></button></form>
        </nav>
    </aside>

    <div class="admin-nav-backdrop" hidden></div>
    <div class="main-content">
        <header class="topbar">
            <div class="admin-page-heading">
                <button type="button" class="icon-button admin-nav-toggle" data-admin-nav-toggle aria-label="Menu quản trị" aria-controls="admin-navigation" aria-expanded="false"><x-icon name="menu" /></button>
                <h1>@yield('title', 'Dashboard')</h1>
            </div>
            <div class="user"><x-admin-notifications /><span>{{ auth()->user()->name }}</span><a href="{{ route('home') }}" class="btn btn-sm btn-secondary">Xem cửa hàng</a></div>
        </header>

        <main id="main-content" tabindex="-1">@yield('content')</main>
    </div>

    <x-toast-container />
    <x-confirm-modal />
    @stack('scripts')
</body>
</html>
