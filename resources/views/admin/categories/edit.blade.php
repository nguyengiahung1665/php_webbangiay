@extends('admin.layouts.admin')

@section('title', 'Sửa danh mục')

@section('content')
    <div class="page-header">
        <h2>✏️ Sửa danh mục</h2>
        <a href="/admin/danh-muc" class="btn btn-secondary">← Quay lại</a>
    </div>

    <div class="card" style="max-width: 600px;">
        <form method="POST" action="/admin/danh-muc/{{ $category->id }}/sua" id="category-edit-form" data-unsaved-warning>
            @csrf
            <div class="form-group">
                <label for="admin-field-name">Tên danh mục *</label>
                <input type="text" id="admin-field-name" name="name" class="form-control" value="{{ old('name', $category->name) }}" required>
            </div>
            <div class="form-group">
                <label for="admin-field-description">Mô tả</label>
                <textarea id="admin-field-description" name="description" class="form-control"
                    rows="3">{{ old('description', $category->description) }}</textarea>
                @error('description')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="hidden" name="status" value="0">
                    <input type="checkbox" name="status" value="1" {{ $category->status ? 'checked' : '' }}> Hiển thị
                </label>
            </div>
            <button type="submit" class="btn btn-primary">Cập nhật</button>
                <a href="/admin/danh-muc" class="btn btn-secondary" data-cancel-form="category-edit-form">Hủy</a>
        </form>
    </div>
@endsection
