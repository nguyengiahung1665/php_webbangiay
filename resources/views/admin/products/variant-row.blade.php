<div class="variant-row" data-index="{{ $i }}">
    @if(!empty($row['id']))
        <input type="hidden" name="variants[{{ $i }}][id]" value="{{ $row['id'] }}">
        <input type="hidden" name="variants[{{ $i }}][status]" value="{{ (int)($row['status'] ?? true) }}">
        <input type="hidden" name="variants[{{ $i }}][stock_original]" value="{{ $row['stock_original'] ?? $row['stock'] ?? 0 }}">
    @endif
    <label class="variant-field variant-sku"><span class="variant-caption">SKU</span><input class="form-control variant-control" data-variant-sku type="text" value="{{ isset($row['id']) ? $existingSkus->get($row['id']) : '' }}" placeholder="Tự tạo khi lưu" readonly></label>
    <label class="variant-field"><span class="variant-caption">Kích cỡ</span><input class="form-control variant-control" name="variants[{{ $i }}][size]" value="{{ $row['size'] ?? '' }}" maxlength="255" list="catalog-sizes"></label>
    <label class="variant-field"><span class="variant-caption">Tên màu</span><input placeholder="VD: Trắng" class="form-control variant-control" name="variants[{{ $i }}][color_name]" value="{{ $row['color_name'] ?? '' }}" maxlength="255" list="catalog-colors"></label>
    <div class="variant-field" data-color-field>
        <input type="hidden" name="variants[{{ $i }}][color_code]" value="{{ $row['color_code'] ?? '' }}">
        <span class="variant-caption">Ô màu</span>
        <div class="variant-color-actions">
            <input class="form-control variant-control" type="color" data-color-picker value="#d1d5db" aria-label="Chọn màu hiển thị" aria-describedby="variant-color-status-{{ $i }}">
            <button class="variant-clear" type="button" data-color-clear hidden aria-label="Bỏ màu" title="Bỏ màu">×</button>
        </div>
        <small id="variant-color-status-{{ $i }}" class="variant-status" data-color-status aria-live="polite">Chưa chọn màu</small>
    </div>
    <label class="variant-field"><span class="variant-caption">Tồn kho</span><input type="number" class="form-control variant-control" name="variants[{{ $i }}][stock]" value="{{ $row['stock'] ?? '' }}" min="0" max="4294967295" required></label>
    <label class="variant-field"><span class="variant-caption">Giá</span><input type="number" class="form-control variant-control" name="variants[{{ $i }}][price]" value="{{ $row['price'] ?? '' }}" min="0" required></label>
    <label class="variant-field"><span class="variant-caption">Giá sale</span><input type="number" class="form-control variant-control" name="variants[{{ $i }}][sale_price]" value="{{ $row['sale_price'] ?? '' }}" min="0"></label>
    <button type="button" class="variant-remove" onclick="removeVariant(this)" title="Xóa biến thể">Xóa</button>

    @if($variantErrors = $errors->get('variants.'.$i.'.*'))
    <div class="variant-errors">
    @foreach($variantErrors as $messages)
        @foreach($messages as $message)<small class="field-error" role="alert">{{ $message }}</small>@endforeach
    @endforeach
    </div>
    @endif
</div>
