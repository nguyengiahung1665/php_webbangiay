<ul class="support-conversation-list" aria-label="Danh sách hội thoại">
    @forelse($conversations as $conversation)
        @php $unread = $conversation->last_customer_message_id > $conversation->admin_read_message_id; @endphp
        <li><a class="support-conversation-row" href="{{ route('admin.support.show', $conversation->code) }}">
            <span>
                <strong>{{ $conversation->user?->name ?? 'Khách vãng lai' }}</strong>
                @if($conversation->latestSupportMessage)
                    <span class="support-conversation-preview">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($conversation->latestSupportMessage->body), 65) }}</span>
                @endif
                <small>{{ $unread ? 'Có tin nhắn mới' : ($conversation->resolved_at ? 'Đã xử lý' : 'Đang hỗ trợ') }}</small>
            </span>
            <time datetime="{{ $conversation->updated_at->toIso8601String() }}">{{ $conversation->updated_at->copy()->tz('Asia/Ho_Chi_Minh')->format('H:i · d/m/Y') }}</time>
            <span aria-hidden="true" class="support-conversation-arrow">›</span>
        </a></li>
    @empty
        <li class="support-conversations-empty">Chưa có hội thoại phù hợp.</li>
    @endforelse
</ul>
{{ $conversations->links('partials.pagination') }}
