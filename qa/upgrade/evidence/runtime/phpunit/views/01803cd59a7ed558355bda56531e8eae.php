<?php $__env->startSection('title', 'Quản lý Sản phẩm'); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <h2>👟 Quản lý Sản phẩm</h2>
        <a href="/admin/san-pham/tao" class="btn btn-primary">+ Thêm sản phẩm</a>
    </div>

    <div class="card">
        <form method="GET" style="display: flex; gap: 10px; margin-bottom: 16px;">
            <input type="text" name="search" aria-label="Tìm sản phẩm" class="form-control" placeholder="Tìm kiếm sản phẩm..."
                value="<?php echo e(request('search')); ?>" style="max-width: 300px;">
            <select name="category_id" aria-label="Lọc theo danh mục" class="form-control" style="max-width: 200px;" onchange="this.form.submit()">
                <option value="">Tất cả danh mục</option>
                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($cat->id); ?>" <?php echo e(request('category_id') == $cat->id ? 'selected' : ''); ?>><?php echo e($cat->name); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Tìm</button>
            <a href="/admin/san-pham" class="btn btn-sm btn-secondary">Reset</a>
        </form>

        <div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách sản phẩm">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Ảnh</th>
                        <th>Tên sản phẩm</th>
                        <th>Danh mục</th>
                        <th>Thương hiệu</th>
                        <th>Giá</th>
                        <th>Giá KM</th>
                        <th>Trạng thái</th>
                        <th>Nổi bật</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><?php echo e($product->id); ?></td>
                            <td><img src="<?php echo e($product->thumbnail_url); ?>" alt="<?php echo e($product->name); ?>" data-product-image data-fallback-src="<?php echo e(asset('images/product-placeholder.svg')); ?>"
                                    style="width: 50px; height: 50px; object-fit: contain; background:#f5f5f5; border-radius: 6px;"></td>
                            <td style="font-weight: 500;"><?php echo e($product->name); ?></td>
                            <td><?php echo e($product->category->name ?? '—'); ?></td>
                            <td><?php echo e($product->brand->name ?? '—'); ?></td>
                            <td><?php echo e(number_format($product->price)); ?>₫</td>
                            <td><?php echo e($product->sale_price ? number_format($product->sale_price) . '₫' : '—'); ?></td>
                            <td>
                                <span class="badge badge-<?php echo e($product->status ? 'green' : 'red'); ?>">
                                    <?php echo e($product->status ? 'Hiện' : 'Ẩn'); ?>

                                </span>
                            </td>
                            <td><?php echo e($product->featured ? '⭐' : '—'); ?></td>
                            <td>
                                <a href="/admin/san-pham/<?php echo e($product->id); ?>/sua" class="btn btn-sm btn-warning">Sửa</a>
                                <form method="POST" action="/admin/san-pham/<?php echo e($product->id); ?>/xoa" style="display:inline" data-confirm-title="Ngừng kinh doanh sản phẩm" data-confirm="Bạn có chắc muốn ngừng kinh doanh '<?php echo e($product->name); ?>'? Lịch sử đơn hàng vẫn được giữ nguyên." data-confirm-text="Ngừng kinh doanh" data-confirm-type="danger">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
        <div class="pagination"><?php echo e($products->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/products/index.blade.php ENDPATH**/ ?>