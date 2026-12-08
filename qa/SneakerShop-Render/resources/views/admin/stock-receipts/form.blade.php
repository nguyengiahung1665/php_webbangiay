@extends('admin.layouts.admin')
@section('title', 'Phiếu nhập kho')
@section('content')
<div class="page-header"><h2>{{ $receipt ? 'Phiếu PN-'.$receipt->id : 'Tạo phiếu nhập kho' }}</h2><a class="btn btn-secondary" href="{{ route('admin.stock-receipts.index') }}">Danh sách phiếu</a></div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

@if($receipt && $lines)
<section class="card" aria-labelledby="stock-preview">
    <h3 id="stock-preview">{{ $receipt->confirmed_at ? 'Lịch sử đã xác nhận' : 'Xem trước thay đổi tồn kho' }}</h3>
    <p>{{ $receipt->supplier }} · Nhận ngày {{ $receipt->received_on }} · Chứng từ: {{ $receipt->reference ?: '—' }}</p>
    <p>Người tạo: {{ $receipt->creator ?: '—' }} @if($receipt->confirmed_at) · Xác nhận: {{ $receipt->confirmer ?: '—' }} ({{ $receipt->confirmed_at }}) @endif</p>
    @if($receipt->note)<p>Ghi chú: {{ $receipt->note }}</p>@endif
    <div style="overflow-x:auto"><table class="table">
        <thead><tr><th>SKU</th><th>Mẫu / Màu / Size</th><th>{{ $receipt->confirmed_at ? 'Tồn trước nhập' : 'Tồn hiện tại' }}</th><th>Thực nhận</th><th>{{ $receipt->confirmed_at ? 'Tồn sau nhập' : 'Tồn dự kiến' }}</th></tr></thead>
        <tbody>@foreach($lines as $line)
        <tr><td>{{ $line->sku }}</td><td>{{ $line->product_name }} / {{ $line->color_name ?: '—' }} / {{ $line->size ?: '—' }}</td><td>{{ ($receipt->confirmed_at ? $line->stock_before : $line->current_stock) ?? '—' }}</td><td>+{{ $line->quantity }}</td><td>{{ ($receipt->confirmed_at ? $line->stock_after : ($line->current_stock === null ? null : $line->current_stock + $line->quantity)) ?? '—' }}</td></tr>
        @endforeach</tbody>
    </table></div>
    @if(!$receipt->confirmed_at && !$errors->any())
        <p>Xác nhận sẽ cộng vào tồn mới nhất. Phiếu đã xác nhận không sửa được.</p>
        <form method="post" action="{{ route('admin.stock-receipts.confirm', $receipt->id) }}">
            @csrf
            <input type="hidden" name="revision" value="{{ $receipt->revision }}">
            <button class="btn btn-primary" type="submit">Xác nhận và cộng tồn</button>
        </form>
    @endif
</section>
@endif

@if(!$receipt?->confirmed_at)
<section class="card">
    <h3>{{ $receipt ? 'Sửa bản nháp' : 'Thông tin phiếu' }}</h3>
    <form method="post" enctype="multipart/form-data" action="{{ $receipt ? route('admin.stock-receipts.save', $receipt->id) : route('admin.stock-receipts.store') }}" id="stock-form">
        @csrf
        @if($receipt)<input type="hidden" name="revision" value="{{ $receipt->revision }}">@endif
        <div class="form-grid">
            <label>Nhà cung cấp <input name="supplier" class="form-control" required maxlength="255" value="{{ old('supplier', $receipt->supplier ?? '') }}"></label>
            <label>Số chứng từ <input name="reference" class="form-control" maxlength="255" value="{{ old('reference', $receipt->reference ?? '') }}"></label>
            <label>Ngày nhận <input type="date" name="received_on" class="form-control" required value="{{ old('received_on', $receipt->received_on ?? now()->toDateString()) }}"></label>
            <label>Ghi chú <textarea name="note" class="form-control" maxlength="2000">{{ old('note', $receipt->note ?? '') }}</textarea></label>
        </div>
        <fieldset style="margin:16px 0;padding:12px;border:1px solid #bbb">
            <legend>Nhập từ Excel</legend>
            <a class="btn btn-secondary" href="{{ route('admin.stock-receipts.template') }}">Tải mẫu Excel</a>
            <p>Điền SKU và số lượng thực nhận. Nếu chọn tệp, các dòng trong tệp thay thế bảng nhập tay khi lưu nháp, không nối thêm.</p>
            <label>Chọn tệp .xlsx <input type="file" class="form-control" name="workbook" accept=".xlsx"></label>
        </fieldset>
        <fieldset style="margin:16px 0;padding:12px;border:1px solid #bbb">
            <legend>Nhập tay</legend>
            <label>Tìm theo SKU hoặc tên mẫu <input type="search" class="form-control" id="receipt-search" minlength="2" maxlength="100" autocomplete="off"></label>
            <button type="button" class="btn btn-secondary" id="receipt-search-button">Tìm SKU</button>
            <div id="receipt-matches" aria-live="polite" style="display:grid;gap:5px;margin:8px 0"></div>
            <div id="receipt-lines">
                @foreach(array_values(old('lines', collect($lines)->map(fn ($line) => ['sku' => $line->sku, 'quantity' => $line->quantity])->all() ?: [['sku' => '', 'quantity' => '']])) as $i => $line)
                    <div class="receipt-line form-grid" style="margin:8px 0">
                        <label>SKU <input class="form-control" name="lines[{{ $i }}][sku]" maxlength="100" value="{{ $line['sku'] ?? '' }}"></label>
                        <label>Số lượng thực nhận <input class="form-control" type="number" min="1" max="1000000" step="1" name="lines[{{ $i }}][quantity]" value="{{ $line['quantity'] ?? '' }}"></label>
                        <button class="btn btn-secondary" type="button" data-remove>Xóa dòng</button>
                    </div>
                @endforeach
            </div>
            <button class="btn btn-secondary" type="button" id="receipt-add">+ Thêm dòng</button>
        </fieldset>
        <button class="btn btn-primary" type="submit">Lưu nháp và xem trước</button>
    </form>
</section>
@push('scripts')
<script>
(() => {
    const rows = document.getElementById('receipt-lines');
    const search = document.getElementById('receipt-search');
    const matches = document.getElementById('receipt-matches');
    let index = rows.children.length;
    function add(sku = '') {
        const row = document.createElement('div');
        row.className = 'receipt-line form-grid';
        row.style.margin = '8px 0';
        row.innerHTML = '<label>SKU <input class="form-control" maxlength="100"></label><label>Số lượng thực nhận <input class="form-control" type="number" min="1" max="1000000" step="1"></label><button class="btn btn-secondary" type="button" data-remove>Xóa dòng</button>';
        const inputs = row.querySelectorAll('input');
        inputs[0].name = 'lines[' + index + '][sku]';
        inputs[0].value = sku;
        inputs[1].name = 'lines[' + index + '][quantity]';
        index++;
        rows.append(row);
        inputs[sku ? 1 : 0].focus();
    }
    document.getElementById('receipt-add').onclick = () => add();
    rows.addEventListener('click', event => {
        if (event.target.closest('[data-remove]')) event.target.closest('.receipt-line').remove();
    });
    async function lookup() {
        const q = search.value.trim();
        matches.textContent = q.length < 2 ? 'Nhập ít nhất 2 ký tự.' : 'Đang tìm…';
        if (q.length < 2) return;
        try {
            const url = new URL(@json(route('admin.stock-receipts.search')), location.href);
            url.searchParams.set('q', q);
            const result = await fetch(url, {headers: {Accept: 'application/json'}});
            if (!result.ok) throw new Error();
            const items = await result.json();
            matches.textContent = items.length ? '' : 'Không tìm thấy SKU.';
            for (const item of items) {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'btn btn-secondary';
                option.textContent = [item.sku, item.name, item.color || 'Không màu', item.size || 'Không size', 'Tồn ' + item.stock].join(' · ');
                option.onclick = () => {
                    const current = Array.from(rows.querySelectorAll('input[name$="[sku]"]'));
                    const existing = current.find(input => input.value.toLowerCase() === item.sku.toLowerCase());
                    const empty = current.find(input => !input.value);
                    if (existing) {
                        existing.closest('.receipt-line').querySelector('input[type=number]').focus();
                    } else if (empty) {
                        empty.value = item.sku;
                        empty.closest('.receipt-line').querySelector('input[type=number]').focus();
                    } else add(item.sku);
                };
                matches.append(option);
            }
        } catch {
            matches.textContent = 'Không tìm được lúc này. Anh có thể nhập SKU trực tiếp.';
        }
    }
    document.getElementById('receipt-search-button').onclick = lookup;
    search.addEventListener('keydown', event => {
        if (event.key === 'Enter') { event.preventDefault(); lookup(); }
    });
})();
</script>
@endpush
@endif
@endsection
