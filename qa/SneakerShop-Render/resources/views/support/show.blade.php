@extends($asAdmin ? 'admin.layouts.admin' : 'layouts.app')
@section('title', 'Hội thoại hỗ trợ')
@section('content')
@php $prefix = $asAdmin ? 'admin.support.' : 'support.'; @endphp
<div class="{{ $asAdmin ? 'card support-thread-admin' : 'container page-shell' }} support-thread"
    @if($messages->currentPage() === 1)
        data-support-live="thread"
        data-support-poll="{{ route($prefix.'poll', $conversation->code, false) }}"
        data-support-channel="private-support.{{ $conversation->code }}"
    @endif>
    <header class="support-chat-head">
        <a class="support-back" href="{{ route($prefix.'inbox') }}">← Quay lại</a>
        <div class="support-chat-heading">
            <div>
                <p>{{ $asAdmin ? 'Hỗ trợ khách hàng' : 'Hỗ trợ mua hàng' }}</p>
                <h1 class="support-thread-title">{{ $asAdmin ? ($conversation->user?->name ?? 'Khách vãng lai') : 'Chat với cửa hàng' }}</h1>
            </div>
            <span id="support-status" @class(['badge', 'badge-green' => $conversation->resolved_at, 'badge-yellow' => !$conversation->resolved_at]) role="status">{{ $conversation->resolved_at ? 'Đã xử lý' : 'Đang hỗ trợ' }}</span>
        </div>
    </header>
    <p class="support-live-connection" id="support-live-status" role="status" hidden></p>
    <ol id="support-messages" class="support-messages" aria-label="Tin nhắn trong hội thoại" aria-live="polite" tabindex="0">
        @foreach($messages->getCollection()->reverse() as $message)
            <li @class(['is-shop' => $message->role === 'admin']) data-id="{{ $message->id }}"><strong>{{ $message->role === 'admin' ? 'Cửa hàng' : 'Khách' }}</strong> <time datetime="{{ $message->created_at->toIso8601String() }}" title="{{ $message->created_at->copy()->tz('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s') }}">{{ $message->created_at->copy()->tz('Asia/Ho_Chi_Minh')->format('H:i:s · d/m/Y') }}</time><p>{{ $message->body }}</p></li>
        @endforeach
    </ol>
    {{ $messages->links('partials.pagination') }}
    @if($asAdmin)
        <div class="order-actions support-chat-actions">
            <form method="POST" action="{{ route($prefix.'read', $conversation->code) }}">@csrf<button class="btn btn-secondary btn-sm">Đánh dấu đã đọc</button></form>
            <form id="support-resolve-form" method="POST" action="{{ route('admin.support.resolve', $conversation->code) }}" @if($conversation->resolved_at) hidden @endif>@csrf<button class="btn btn-secondary btn-sm">Kết thúc hỗ trợ</button></form>
        </div>
    @endif
    <form class="support-composer" method="POST" data-support-composer action="{{ route($prefix.'reply', $conversation->code) }}">
        @csrf
        <label for="support-message" class="sr-only">Nhập tin nhắn</label>
        <div class="support-chat-input">
            <textarea id="support-message" name="message" class="form-control" rows="1" placeholder="Nhập tin nhắn…" required maxlength="1500">{{ old('message') }}</textarea>
            <button type="submit" class="btn btn-primary">Gửi</button>
        </div>
        @error('message')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        <p id="support-send-status" role="status" hidden></p>
    </form>
</div>
@endsection
@include('support.live-assets')
