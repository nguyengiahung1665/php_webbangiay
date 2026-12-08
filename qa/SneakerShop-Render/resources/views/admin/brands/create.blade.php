@extends('admin.layouts.admin')

@section('title', 'Thêm thương hiệu')

@section('content')
    <div class="page-header">
        <h2>➕ Thêm thương hiệu</h2>
        <a href="/admin/thuong-hieu" class="btn btn-secondary">← Quay lại</a>
    </div>

    <div class="card" style="max-width: 600px;">
        <form method="POST" action="/admin/thuong-hieu" id="brand-form" data-unsaved-warning>
            @csrf
            <div class="form-group">
                <label for="admin-field-name">Tên thương hiệu *</label>
                <input type="text" id="admin-field-name" name="name" class="form-control" value="{{ old('name') }}" required>
                @error('name')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="hidden" name="status" value="0">
                    <input type="checkbox" name="status" value="1" checked> Hiển thị
                </label>
            </div>
            <button type="submit" class="btn btn-primary">Lưu</button>
                <a href="/admin/thuong-hieu" class="btn btn-secondary" data-cancel-form="brand-form">Hủy</a>
            <button type="button" class="btn btn-sm btn-secondary"
                onclick="ConfirmModal.open({title:'Xóa dữ liệu đã nhập',message:'Bạn có chắc muốn xóa toàn bộ dữ liệu đã nhập?',confirmText:'Xóa dữ liệu',type:'danger',onConfirm:()=>{AdminFormDraft.clear('brand');document.getElementById('brand-form').reset();}})">🗑️
                Xóa dữ liệu nháp</button>
        </form>
    </div>

    <script src="{{ asset('js/admin-form-draft.js') }}"></script>
    <script>
        if (window.AdminFormDraft) {
            AdminFormDraft.autoSave(document.getElementById('brand-form'), 'brand');
        }
    </script>
@endsection
