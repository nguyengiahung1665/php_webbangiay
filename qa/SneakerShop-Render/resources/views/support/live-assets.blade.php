@push('styles')
<link rel="stylesheet" href="{{ asset('css/support-live.css') }}">
@endpush
@push('scripts')
@php
$supportLiveConfig = [
    'auth' => route('support.socket', absolute: false),
    'key' => config('broadcasting.connections.support-reverb.key'),
    'host' => config('broadcasting.connections.support-reverb.options.host'),
    'port' => config('broadcasting.connections.support-reverb.options.port'),
    'tls' => config('broadcasting.connections.support-reverb.options.useTLS'),
];
@endphp
<script type="application/json" id="support-live-config">@json($supportLiveConfig)</script>
<script defer src="{{ asset('js/support-live.js') }}"></script>
@endpush
