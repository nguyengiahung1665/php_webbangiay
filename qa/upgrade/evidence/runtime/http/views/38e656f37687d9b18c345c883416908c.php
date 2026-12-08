<?php $__env->startSection('title', 'Thêm sản phẩm'); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <h2>➕ Thêm sản phẩm</h2>
        <a href="/admin/san-pham" class="btn btn-secondary">← Quay lại</a>
    </div>

    <div class="card">
        <form method="POST" action="/admin/san-pham" enctype="multipart/form-data" id="product-form" data-unsaved-warning>
            <?php echo csrf_field(); ?>
            <?php if($errors->any()): ?>
                <div class="alert alert-error" role="alert" data-validation-summary><ul><?php $__currentLoopData = $errors->getMessages(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => $messages): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php $__currentLoopData = $messages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $message): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li data-error-field="<?php echo e($field); ?>"><?php echo e($message); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?> <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div>
            <?php endif; ?>
            <input type="hidden" name="variants_present" value="1">

            <div class="form-grid">
                <div class="form-group">
                    <label for="admin-field-name">Tên sản phẩm *</label>
                    <input type="text" id="admin-field-name" name="name" class="form-control" value="<?php echo e(old('name')); ?>" required>
                    <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <small class="field-error" role="alert"><?php echo e($message); ?></small> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="admin-field-category-id">Danh mục *</label>
                        <select id="admin-field-category-id" name="category_id" class="form-control" required>
                            <option value="">— Chọn —</option>
                            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($cat->id); ?>"><?php echo e($cat->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="admin-field-brand-id">Thương hiệu *</label>
                        <select id="admin-field-brand-id" name="brand_id" class="form-control" required>
                            <option value="">— Chọn —</option>
                            <?php $__currentLoopData = $brands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $brand): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($brand->id); ?>"><?php echo e($brand->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="admin-field-description">Mô tả</label>
                <textarea id="admin-field-description" name="description" class="form-control" rows="4"><?php echo e(old('description')); ?></textarea>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="admin-field-price">Giá gốc *</label>
                    <input type="number" id="admin-field-price" name="price" class="form-control" value="<?php echo e(old('price')); ?>" required min="0">
                </div>
                <div class="form-group">
                    <label for="admin-field-sale-price">Giá khuyến mãi</label>
                    <input type="number" id="admin-field-sale-price" name="sale_price" class="form-control" value="<?php echo e(old('sale_price')); ?>" min="0">
                </div>
            </div>

            <div class="form-group">
                <label for="admin-field-thumbnail">Ảnh đại diện</label>
                <input type="file" id="admin-field-thumbnail" name="thumbnail" class="form-control" accept="image/*">
                <small style="color: #999;">Chọn file ảnh (JPEG, PNG, JPG, GIF, WebP, tối đa 2MB).</small>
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
                    <input type="checkbox" name="status" value="1" checked> Hiển thị
                </label>
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" name="featured" value="1"> Nổi bật
                </label>
            </div>

            <hr style="margin: 20px 0;">

            <h3 class="admin-section-title">Biến thể sản phẩm</h3>
            <p style="font-size: 13px; color: #999; margin-bottom: 8px;">
                Mỗi dòng là 1 tổ hợp size + màu cụ thể với số lượng tồn kho riêng của tổ hợp đó.
                Có thể để trống Size hoặc Màu nếu sản phẩm không phân loại theo chiều đó.
            </p>
            <div id="variants-wrapper">
                <div class="variant-row">
                    <label class="variant-field"><span>SKU</span><input type="text" name="variants[0][sku]" class="form-control" placeholder="SKU" required></label>
                    <label class="variant-field"><span>Kích cỡ</span><input type="text" name="variants[0][size]" class="form-control" placeholder="Size (VD: 39)"></label>
                    <label class="variant-field"><span>Tên màu</span><input type="text" name="variants[0][color_name]" class="form-control" placeholder="Tên màu (VD: Đen)"></label>
                    <label class="variant-field"><span>Mã màu</span><input type="text" name="variants[0][color_code]" class="form-control" placeholder="#000000" pattern="^#[0-9A-Fa-f]{6}$" title="Mã màu dạng #RRGGBB"></label>
                    <label class="variant-field"><span>Tồn kho</span><input type="number" name="variants[0][stock]" class="form-control" placeholder="Số lượng" min="0" required></label>
                    <label class="variant-field"><span>Giá</span><input type="number" name="variants[0][price]" class="form-control" placeholder="Giá" min="0" required></label>
                    <label class="variant-field"><span>Giá sale</span><input type="number" name="variants[0][sale_price]" class="form-control" placeholder="Giá sale" min="0"></label>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="removeVariant(this)">Xóa</button>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-secondary" onclick="addVariant()">+ Thêm biến thể</button>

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
            <?php $__errorArgs = ['images.*'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <small class="field-error" role="alert"><?php echo e($message); ?></small> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

            <div style="margin-top: 24px;">
                <button type="submit" class="btn btn-primary">Lưu sản phẩm</button>
                <a href="/admin/san-pham" class="btn btn-secondary" data-cancel-form="product-form">Hủy</a>
                <button type="button" class="btn btn-sm btn-secondary"
                    onclick="clearDraft()">🗑️ Xóa dữ liệu nháp</button>
            </div>
        </form>
    </div>

    <script src="<?php echo e(asset('js/admin-form-draft.js')); ?>"></script>
    <script>
        let variantIndex = 1;

        function variantRowHtml(i) {
            return `<div class="variant-row">
                    <label class="variant-field"><span>SKU</span><input type="text" name="variants[${i}][sku]" class="form-control" placeholder="SKU" required></label>
                    <label class="variant-field"><span>Kích cỡ</span><input type="text" name="variants[${i}][size]" class="form-control" placeholder="Size (VD: 39)"></label>
                    <label class="variant-field"><span>Tên màu</span><input type="text" name="variants[${i}][color_name]" class="form-control" placeholder="Tên màu (VD: Đen)"></label>
                    <label class="variant-field"><span>Mã màu</span><input type="text" name="variants[${i}][color_code]" class="form-control" placeholder="#000000" pattern="^#[0-9A-Fa-f]{6}$" title="Mã màu dạng #RRGGBB"></label>
                    <label class="variant-field"><span>Tồn kho</span><input type="number" name="variants[${i}][stock]" class="form-control" placeholder="Số lượng" min="0" required></label>
                    <label class="variant-field"><span>Giá</span><input type="number" name="variants[${i}][price]" class="form-control" placeholder="Giá" min="0" required></label>
                    <label class="variant-field"><span>Giá sale</span><input type="number" name="variants[${i}][sale_price]" class="form-control" placeholder="Giá sale" min="0"></label>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="removeVariant(this)">Xóa</button>
                </div>`;
        }

        function addVariant() {
            document.getElementById('variants-wrapper').insertAdjacentHTML('beforeend', variantRowHtml(variantIndex));
            variantIndex++;
        }

        function removeVariant(btn) {
            btn.parentElement.remove();
            if (window.AdminFormDraft) {
                AdminFormDraft.save(document.getElementById('product-form'), 'product');
            }
        }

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
        if (productForm && window.AdminFormDraft) {
            AdminFormDraft.autoSave(productForm, 'product', function (form, key) {
                var data = AdminFormDraft.get(key);
                if (!data) return;

                // Khôi phục các trường thường (text, select, checkbox)
                AdminFormDraft.restore(form, key);

                // Tạo lại các dòng biến thể đã thêm thêm (index >= 1)
                var wrapper = document.getElementById('variants-wrapper');
                var maxIdx = 0;
                for (var name in data) {
                    var m = name.match(/^variants\[(\d+)\]\[(?:size|color_name|stock)\]$/);
                    if (m) maxIdx = Math.max(maxIdx, parseInt(m[1], 10));
                }
                for (var i = 1; i <= maxIdx; i++) {
                    if (data['variants[' + i + '][size]'] !== undefined ||
                        data['variants[' + i + '][color_name]'] !== undefined ||
                        data['variants[' + i + '][stock]'] !== undefined) {
                        wrapper.insertAdjacentHTML('beforeend', variantRowHtml(i));
                    }
                }
                // Đổ giá trị cho các dòng vừa tạo lại
                AdminFormDraft.restore(form, key);
                variantIndex = maxIdx + 1;
            });
        }
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/admin/products/create.blade.php ENDPATH**/ ?>