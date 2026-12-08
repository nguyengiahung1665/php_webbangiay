@extends('layouts.app')
@section('title', 'Chat với cửa hàng')
@section('content')
<div class="container page-shell support-inbox support-thread support-start">
    <header class="support-chat-head">
        <a class="support-back" href="{{ route('support.index') }}">← Quay lại</a>
        <h1 class="support-thread-title">Chat với cửa hàng</h1>
    </header>
    <div class="support-inbox-list">
    @foreach($conversations as $conversation)
        <p><a href="{{ route('support.show', $conversation->code) }}">Mở cuộc trò chuyện trước</a>
        @if($conversation->last_admin_message_id > $conversation->customer_read_message_id) · Có tin nhắn mới @endif</p>
    @endforeach
    </div>
    {{ $conversations->links('partials.pagination') }}
    <ol class="support-messages support-welcome" aria-label="Lời chào từ cửa hàng">
        <li class="is-shop"><strong>Cửa hàng</strong><p>Chào bạn! Bạn cần cửa hàng hỗ trợ gì?</p></li>
    </ol>
    <form class="support-composer" method="POST" data-submit-lock="Đang gửi…" action="{{ route('support.start') }}">
        @csrf
        <label for="support-message" class="sr-only">Nhập tin nhắn</label>
        <div class="support-chat-input">
            <textarea id="support-message" class="form-control" name="message" rows="1" placeholder="Nhập tin nhắn…" required maxlength="1500">{{ old('message') }}</textarea>
            <button type="submit" class="btn btn-primary">Gửi</button>
        </div>
        @error('message')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        <details class="support-policy"><summary>Thông tin riêng tư</summary>Nhân viên có thể đọc tin nhắn để hỗ trợ bạn. Tin nhắn được lưu tối đa 90 ngày kể từ hoạt động cuối.</details>
        <button hidden type="button" id="restore-ai-draft" class="btn btn-secondary">Chép câu hỏi AI vào bản nháp</button>
    </form>
</div>
@endsection
@push('scripts')
<script>
const draftButton = document.getElementById('restore-ai-draft');
const draft = sessionStorage.getItem('support-ai-draft');
if (draft) {
    draftButton.hidden = false;
    draftButton.addEventListener('click', () => {
        document.getElementById('support-message').value = draft;
        sessionStorage.removeItem('support-ai-draft');
        draftButton.hidden = true;
    });
}
</script>
@endpush
@push('styles')
<link rel="stylesheet" href="{{ asset('css/support-live.css') }}">
@endpush
