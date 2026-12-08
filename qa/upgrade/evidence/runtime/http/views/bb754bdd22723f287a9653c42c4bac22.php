<?php $__env->startSection('title', 'Sửa sản phẩm'); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <h2>✏️ Sửa sản phẩm</h2>
        <a href="/admin/san-pham" class="btn btn-secondary">← Quay lại</a>
    </div>

    <div class="card">
        <form method="POST" action="/admin/san-pham/<?php echo e($product->id); ?>/sua" enctype="multipart/form-data" id="product-edit-form" data-unsaved-warning>
            <?php echo csrf_field(); ?>
            <?php if($errors->any()): ?>
                <div class="alert alert-error" role="alert" data-validation-summary><ul><?php $__currentLoopData = $errors->getMessages(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => $messages): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php $__currentLoopData = $messages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $message): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li data-error-field="<?php echo e($field); ?>"><?php echo e($message); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?> <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div>
            <?php endif; ?>
            <input type="hidden" name="variants_present" value="1">

            <div class="form-grid">
                <div class="form-group">
                    <label for="admin-field-name">Tên sản phẩm *</label>
                    <input type="text" id="admin-field-name" name="name" class="form-control" value="<?php echo e(old('name', $product->name)); ?>" required>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="admin-field-category-id">Danh mục *</label>
                        <select id="admin-field-category-id" name="category_id" class="form-control" required>
                            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($cat->id); ?>" <?php echo e($product->category_id == $cat->id ? 'selected' : ''); ?>>
                                    <?php echo e($cat->name); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="admin-field-brand-id">Thương hiệu *</label>
                        <select id="admin-field-brand-id" name="brand_id" class="form-control" required>
                            <?php $__currentLoopData = $brands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $brand): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($brand->id); ?>" <?php echo e($product->brand_id == $brand->id ? 'selected' : ''); ?>>
                                    <?php echo e($brand->name); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="admin-field-description">Mô tả</label>
                <textarea id="admin-field-description" name="description" class="form-control"
                    rows="4"><?php echo e(old('description', $product->description)); ?></textarea>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="admin-field-price">Giá gốc *</label>
                    <input type="number" id="admin-field-price" name="price" class="form-control" value="<?php echo e(old('price', $product->price)); ?>"
                        required min="0">
                </div>
                <div class="form-group">
                    <label for="admin-field-sale-price">Giá khuyến mãi</label>
                    <input type="number" id="admin-field-sale-price" name="sale_price" class="form-control"
                        value="<?php echo e(old('sale_price', $product->sale_price)); ?>" min="0">
                </div>
            </div>

            <div class="form-group">
                <label for="admin-field-thumbnail">Ảnh đại diện</label>
                <?php if($product->thumbnail_url): ?>
                    <div style="margin-bottom: 8px;">
                        <img src="<?php echo e($product->thumbnail_url); ?>" alt="Current thumbnail" data-product-image data-fallback-src="<?php echo e(asset('images/product-placeholder.svg')); ?>"
                            style="width: 100px; height: 100px; object-fit: contain; background:#f5f5f5; border-radius: 8px; border: 1px solid #e0e0e0;">
                    </div>
                <?php endif; ?>
                <input type="file" id="admin-field-thumbnail" name="thumbnail" class="form-control" accept="image/*">
                <small style="color: #999;">Chọn file ảnh mới nếu muốn thay đổi (JPEG, PNG, JPG, GIF, WebP, tối đa
                    2MB).</small>
                <?php $__errorArgs = ['thumbnail'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <small class="field-error" role="alert"><?php echo e($message); ?></small> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div style="display: flex; gap: 20px; margin-bottom: 16px;">
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="hidden" name="status" value="0">
                    <input type="checkbox" name="status" value="1" <?php echo e($product->status ? 'checked' : ''); ?>> Hiển thị
                </label>
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" name="featured" value="1" <?php echo e($product->featured ? 'checked' : ''); ?>> Nổi bật
                </label>
            </div>

            <hr style="margin: 20px 0;">

            <h3 class="admin-section-title">Biến thể sản phẩm</h3>
            <p style="font-size: 13px; color: #999; margin-bottom: 8px;">
                Mỗi dòng là 1 tổ hợp size + màu cụ thể với số lượng tồn kho riêng của tổ hợp đó.
                Có thể để trống Size hoặc Màu nếu sản phẩm không phân loại theo chiều đó.
            </p>
            <div id="variants-wrapper">
                <?php $__empty_1 = true; $__currentLoopData = $product->variants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $variant): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="variant-row">
                        <input type="hidden" name="variants[<?php echo e($i); ?>][id]" value="<?php echo e($variant->id); ?>">
                        <label class="variant-field"><span>SKU</span><input type="text" name="variants[<?php echo e($i); ?>][sku]" class="form-control" placeholder="SKU"
                            value="<?php echo e($variant->sku); ?>" required></label>
                        <label class="variant-field"><span>Kích cỡ</span><input type="text" name="variants[<?php echo e($i); ?>][size]" class="form-control" placeholder="Size (VD: 39)"
                            value="<?php echo e($variant->size); ?>"></label>
                        <label class="variant-field"><span>Tên màu</span><input type="text" name="variants[<?php echo e($i); ?>][color_name]" class="form-control" placeholder="Tên màu (VD: Đen)"
                            value="<?php echo e($variant->color_name); ?>"></label>
                        <label class="variant-field"><span>Mã màu</span><input type="text" name="variants[<?php echo e($i); ?>][color_code]" class="form-control" placeholder="#000000"
                            pattern="^#[0-9A-Fa-f]{6}$" title="Mã màu dạng #RRGGBB" value="<?php echo e($variant->color_code); ?>"></label>
                        <label class="variant-field"><span>Tồn kho</span><input type="number" name="variants[<?php echo e($i); ?>][stock]" class="form-control" placeholder="Số lượng"
                            min="0" value="<?php echo e($variant->stock); ?>" required></label>
                        <label class="variant-field"><span>Giá</span><input type="number" name="variants[<?php echo e($i); ?>][price]" class="form-control" placeholder="Giá"
                            min="0" value="<?php echo e($variant->price); ?>" required></label>
                        <label class="variant-field"><span>Giá sale</span><input type="number" name="variants[<?php echo e($i); ?>][sale_price]" class="form-control" placeholder="Giá sale"
                            min="0" value="<?php echo e($variant->sale_price); ?>"></label>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="this.parentElement.remove()">Xóa</button>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="variant-row">
                        <label class="variant-field"><span>SKU</span><input type="text" name="variants[0][sku]" class="form-control" placeholder="SKU" required></label>
                        <label class="variant-field"><span>Kích cỡ</span><input type="text" name="variants[0][size]" class="form-control" placeholder="Size (VD: 39)"></label>
                        <label class="variant-field"><span>Tên màu</span><input type="text" name="variants[0][color_name]" class="form-control" placeholder="Tên màu (VD: Đen)"></label>
                        <label class="variant-field"><span>Mã màu</span><input type="text" name="variants[0][color_code]" class="form-control" placeholder="#000000" pattern="^#[0-9A-Fa-f]{6}$" title="Mã màu dạng #RRGGBB"></label>
                        <label class="variant-field"><span>Tồn kho</span><input type="number" name="variants[0][stock]" class="form-control" placeholder="Số lượng" min="0" required></label>
                        <label class="variant-field"><span>Giá</span><input type="number" name="variants[0][price]" class="form-control" placeholder="Giá" min="0" required></label>
                        <label class="variant-field"><span>Giá sale</span><input type="number" name="variants[0][sale_price]" class="form-control" placeholder="Giá sale" min="0"></label>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="this.parentElement.remove()">Xóa</button>
                    </div>
                <?php endif; ?>
            </div>
            <button type="button" class="btn btn-sm btn-secondary" onclick="addVariant()">+ Thêm biến thể</button>
            <p style="font-size: 13px; color: #999; margin-top: 6px;">Xóa hết dòng (để trống) và bấm "Cập nhật" sẽ ngừng bán toàn bộ biến thể của sản phẩm, giữ lịch sử đơn hàng.</p>

            <hr style="margin: 20px 0;">

            <h4 style="margin-bottom: 16px;">🖼️ Thêm ảnh gallery (upload nhiều file)</h4>
            <input type="file" name="images[]" aria-label="Ảnh bổ sung" class="form-control" accept="image/*" multiple style="padding: 8px;">
            <small style="color: #999;">Ảnh mới sẽ được thêm vào, không xóa ảnh cũ (tối đa 2MB mỗi file).</small>
            <?php $__errorArgs = ['images.*'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <small class="field-error" role="alert"><?php echo e($message); ?></small> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

            <?php if($product->images->count()): ?>
                <h5 style="margin: 16px 0 8px;">Ảnh hiện tại (tick để xóa)</h5>
                <div style="display: flex; flex-wrap: wrap; gap: 12px;">
                    <?php $__currentLoopData = $product->images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $image): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <label style="text-align: center; cursor: pointer;">
                            <img src="<?php echo e($image->image_url); ?>" alt="Ảnh gallery <?php echo e($loop->iteration); ?>" data-product-image data-fallback-src="<?php echo e(asset('images/product-placeholder.svg')); ?>"
                                style="width: 80px; height: 80px; object-fit: contain; background:#f5f5f5; border-radius: 6px; border: 1px solid #e0e0e0; display: block; margin-bottom: 4px;">
                            <input type="checkbox" name="delete_images[]" value="<?php echo e($image->id); ?>"> Xóa
                        </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>

            <div style="margin-top: 24px;">
                <button type="submit" class="btn btn-primary">Cập nhật</button>
                <a href="/admin/san-pham" class="btn btn-secondary" data-cancel-form="product-edit-form">Hủy</a>
            </div>
        </form>
    </div>

    <script>
        let variantIndex = <?php echo e($product->variants->count() ?: 1); ?>;

        function addVariant() {
            const html = `<div class="variant-row">
                    <label class="variant-field"><span>SKU</span><input type="text" name="variants[${variantIndex}][sku]" class="form-control" placeholder="SKU" required></label>
                    <label class="variant-field"><span>Kích cỡ</span><input type="text" name="variants[${variantIndex}][size]" class="form-control" placeholder="Size (VD: 39)"></label>
                    <label class="variant-field"><span>Tên màu</span><input type="text" name="variants[${variantIndex}][color_name]" class="form-control" placeholder="Tên màu (VD: Đen)"></label>
                    <label class="variant-field"><span>Mã màu</span><input type="text" name="variants[${variantIndex}][color_code]" class="form-control" placeholder="#000000" pattern="^#[0-9A-Fa-f]{6}$" title="Mã màu dạng #RRGGBB"></label>
                    <label class="variant-field"><span>Tồn kho</span><input type="number" name="variants[${variantIndex}][stock]" class="form-control" placeholder="Số lượng" min="0" required></label>
                    <label class="variant-field"><span>Giá</span><input type="number" name="variants[${variantIndex}][price]" class="form-control" placeholder="Giá" min="0" required></label>
                    <label class="variant-field"><span>Giá sale</span><input type="number" name="variants[${variantIndex}][sale_price]" class="form-control" placeholder="Giá sale" min="0"></label>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="this.parentElement.remove()">Xóa</button>
                </div>`;
            document.getElementById('variants-wrapper').insertAdjacentHTML('beforeend', html);
            variantIndex++;
        }
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/products/edit.blade.php ENDPATH**/ ?>