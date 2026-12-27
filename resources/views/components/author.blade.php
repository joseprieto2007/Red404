@props(['user', 'large' => false, 'previewColor' => null, 'previewRoleLabel' => null])
@php($role = $user?->roleModel())
<span {{ $attributes->class(['author', 'author-large' => $large, 'role-'.($user?->role ?? 'user')]) }} style="--role-color: {{ $previewColor ?? $role?->color ?? 'var(--ink)' }}; --post-role-color: {{ $role?->postColor() ?? 'transparent' }}">
    @if($user)
        <a href="{{ route('users.show', $user->username) }}" aria-label="Perfil de {{ $user->name }}">
            <x-avatar :user="$user" :small="! $large" />
        </a>
        <a href="{{ route('users.show', $user->username) }}">
            {{ $user->name }}@if($user->role !== \App\Models\User::ROLE_USER || $previewRoleLabel)<span class="sr-only"> ({{ $previewRoleLabel ?? $user->roleLabel() }})</span>@endif
        </a>
    @else
        <span>Cuenta eliminada</span>
    @endif
</span>
