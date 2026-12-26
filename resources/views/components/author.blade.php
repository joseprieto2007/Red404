@props(['user', 'large' => false])
@php($role = $user?->roleModel())
<span {{ $attributes->class(['author', 'author-large' => $large, 'role-'.($user?->role ?? 'user')]) }} style="--role-color: {{ $role?->color ?? 'transparent' }}; --post-role-color: {{ $role?->postColor() ?? 'transparent' }}">
    @if($user)
        <a href="{{ route('users.show', $user->username) }}" aria-label="Perfil de {{ $user->name }}">
            <x-avatar :user="$user" />
        </a>
        <a href="{{ route('users.show', $user->username) }}">
            {{ $user->name }}@if($user->role !== \App\Models\User::ROLE_USER)<span class="sr-only"> ({{ $user->roleLabel() }})</span>@endif
        </a>
    @else
        <span>Cuenta eliminada</span>
    @endif
</span>
