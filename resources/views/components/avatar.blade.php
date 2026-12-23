@props(['user'])
@if($user->avatar_path)
    <img {{ $attributes->class('avatar') }} src="{{ route('users.avatar', $user->username) }}" alt="">
@else
    <span {{ $attributes->class('avatar') }} aria-hidden="true">{{ $user->initials() }}</span>
@endif
