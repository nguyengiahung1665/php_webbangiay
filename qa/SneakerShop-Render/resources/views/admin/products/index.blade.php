@extends('admin.layouts.admin')

@section('title', 'Quản lý Sản phẩm')

@section('content')
    <div class="page-header audit-admin-actions">
        <a href="/admin/san-pham/tao" class="btn btn-primary">+ Thêm sản phẩm</a>
    </div>

    <div class="card">
        <form method="GET" class="order-actions payment-filters">
            <input type="text" name="search" aria-label="Tìm sản phẩm" class="form-control" placeholder="Tìm kiếm sản phẩm..."
                value="{{ request('search') }}" style="max-width: 300px;">
            <select name="category_id" aria-label="Lọc theo danh mục" class="form-control" style="max-width: 200px;" onchange="this.form.submit()">
                <option value="">Tất cả danh mục</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}
                    </option>
                @endforeach
            </select>
            <div class="audit-filter-buttons">
                <button type="submit" class="btn btn-primary btn-sm">Tìm</button>
                <a href="/admin/san-pham" class="btn btn-sm btn-secondary">Xóa bộ lọc</a>
            </div>
        </form>

        <p class="audit-table-hint">Cuộn ngang để xem thêm cột.</p>
        <div class="table-wrap audit-table-wrap" tabindex="0" role="region" aria-label="Danh sách sản phẩm">
            <table class="audit-data-table" role="table">
                <thead role="rowgroup">
                    <tr>
                        <th>ID</th>
                        <th>Ảnh</th>
                        <th>Tên sản phẩm</th>
                        <th>Giá</th>
                        <th>Giá KM</th>
                        <th>Trạng thái</th>
                        <th>Danh mục</th>
                        <th>Thương hiệu</th>
                        <th>Nổi bật</th>
                        <th scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach($products as $product)
                        <tr role="row">
                            <td role="cell" data-label="ID">{{ $product->id }}</td>
                            <td role="cell" data-label="Ảnh"><img src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}" data-product-image data-fallback-src="{{ asset('images/product-placeholder.svg') }}"
                                    style="width: 50px; height: 50px; object-fit: contain; background:#f5f5f5; border-radius: 6px;"></td>
                            <td role="cell" data-label="Tên sản phẩm" style="font-weight: 500;">{{ $product->name }}</td>
                            <td role="cell" data-label="Giá">{{ number_format($product->price) }}₫</td>
                            <td role="cell" data-label="Giá KM">{{ $product->sale_price ? number_format($product->sale_price) . '₫' : '—' }}</td>
                            <td role="cell" data-label="Trạng thái">
                                <span class="badge badge-{{ $product->status ? 'green' : 'red' }}">
                                    {{ $product->status ? 'Hiện' : 'Ẩn' }}
                                </span>
                            </td>
                            <td role="cell" data-label="Danh mục">{{ $product->category->name ?? '—' }}</td>
                            <td role="cell" data-label="Thương hiệu">{{ $product->brand->name ?? '—' }}</td>
                            <td role="cell" data-label="Nổi bật">{{ $product->featured ? '⭐' : '—' }}</td>
                            <td role="cell" data-label="Thao tác">
                                <a href="/admin/san-pham/{{ $product->id }}/sua" class="btn btn-sm btn-warning">Sửa</a>
                                <form method="POST" action="/admin/san-pham/{{ $product->id }}/xoa" style="display:inline" data-confirm-title="Ngừng kinh doanh sản phẩm" data-confirm="Bạn có chắc muốn ngừng kinh doanh '{{ $product->name }}'? Lịch sử đơn hàng vẫn được giữ nguyên." data-confirm-text="Ngừng kinh doanh" data-confirm-type="danger">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $products->links() }}</div>
    </div>
@endsection
