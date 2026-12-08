@extends('admin.layouts.admin')
@section('title', 'Hỗ trợ khách hàng')
@section('content')
<div class="card support-inbox-card">
    <h1>Chat với khách hàng</h1>
    <form method="GET" class="order-actions support-admin-filters">
        <input class="form-control" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Tìm theo tên hoặc email" aria-label="Tìm hội thoại">
        <select class="form-control" name="status" aria-label="Trạng thái">
            @foreach(['' => 'Tất cả', 'unread' => 'Chưa đọc', 'open' => 'Chưa xử lý', 'resolved' => 'Đã giải quyết'] as $status => $label)
                <option value="{{ $status }}" @selected(request('status', '') === $status)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary">Tìm</button>
    </form>
    <p class="support-live-connection" id="support-live-status" role="status" hidden></p>
    <div id="support-admin-conversations" data-support-live="inbox" data-support-channel="private-support.inbox">
        @include('support.admin-conversations')
    </div>
</div>
<details class="card support-ai-stats">
    <summary>Thống kê trợ lý AI</summary>
    @foreach($topics as $topic)<p>{{ $topic->topic }} · {{ $topic->result }} · {{ $topic->total }} lượt</p>@endforeach
    <div class="table-wrap" tabindex="0" role="region" aria-label="Câu hỏi gửi đến trợ lý AI"><table><thead><tr><th>Chủ đề</th><th>Kết quả</th><th>Thời điểm</th></tr></thead><tbody>
        @forelse($questions as $question)<tr><td>{{ $question->topic }}</td><td>{{ $question->result }}</td><td>{{ $question->created_at }}</td></tr>@empty<tr><td colspan="3" class="table-empty">Chưa có câu hỏi được thống kê.</td></tr>@endforelse</tbody></table></div>{{ $questions->links('partials.pagination') }}
</details>
@endsection

@include('support.live-assets')
