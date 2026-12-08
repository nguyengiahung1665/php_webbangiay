@props(['user', 'large' => false])
<span @class(['account-avatar', 'account-avatar--large' => $large]) aria-hidden="true">
    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
    @if($user->avatar_path)<img src="{{ route('profile.avatar') }}" alt="" data-avatar-image>@endif
</span>
