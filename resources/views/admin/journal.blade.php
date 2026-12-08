@extends('admin.layouts.admin')
@section('title', 'Nhật ký hoạt động')
@section('content')
<div class="card">
    <nav class="order-actions"><a class="btn btn-secondary" href="{{ route('admin.journal') }}">Thay đổi quan trọng</a><a class="btn btn-secondary" href="{{ route('admin.journal', ['tab'=>'customer']) }}">Hoạt động khách hàng</a></nav>
    <form method="GET" class="manage-form">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <label>Mã tác nhân <input class="form-control" name="actor" type="number" min="1" value="{{ request('actor') }}"></label>
        <label>Sự kiện <select class="form-control" name="action"><option value="">Tất cả</option>@foreach($actions as $action)<option @selected(request('action') === $action)>{{ $action }}</option>@endforeach</select></label>
        <label>Từ ngày <input class="form-control" type="date" name="from" value="{{ request('from') }}"></label>
        <label>Đến ngày <input class="form-control" type="date" name="to" value="{{ request('to') }}"></label>
        <div><button class="btn btn-primary">Lọc</button></div>
    </form>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Nhật ký hoạt động"><table><thead><tr><th>Thời điểm</th><th>Tác nhân</th><th>Sự kiện</th><th>Tài nguyên</th><th>Đối chiếu</th></tr></thead><tbody>
    @foreach($rows as $row)
        <tr><td>{{ $row->created_at }}</td><td>{{ $row->actor_name ?? '—' }} {{ $row->actor_id ? '#'.$row->actor_id : '' }} · {{ $row->actor_role }}</td>
            <td>{{ $row->action }}</td><td>{{ $row->resource_type }} {{ $row->resource_id ? '#'.$row->resource_id : '' }}</td>
            <td>{{ $row->request_id }} @if($row->metadata)<details><summary>Thay đổi</summary><p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $row->metadata }}</p></details>@endif</td></tr>
    @endforeach
    </tbody></table></div>{{ $rows->links() }}
</div>
@endsection
