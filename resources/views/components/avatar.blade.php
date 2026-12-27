@props(['user', 'small' => false])
@if($user->avatar_path)
    <img {{ $attributes->class('avatar') }} src="{{ $user->avatarUrl($small) }}" @if($small) loading="lazy" @endif alt="">
@else
    <span {{ $attributes->class('avatar') }} aria-hidden="true">{{ $user->initials() }}</span>
@endif
