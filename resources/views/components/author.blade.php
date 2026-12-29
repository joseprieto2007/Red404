@props(['user', 'large' => false, 'previewColor' => null, 'previewRoleLabel' => null, 'avatarEditUrl' => null])
@php($role = $user?->roleModel())
<span {{ $attributes->class(['author', 'author-large' => $large, 'role-'.($user?->role ?? 'user')]) }} style="--role-color: {{ $previewColor ?? $role?->color ?? 'var(--ink)' }}; --post-role-color: {{ $role?->postColor() ?? 'transparent' }}">
    @if($user)
        @if($avatarEditUrl)
            <a class="avatar-picker profile-avatar-edit-link" href="{{ $avatarEditUrl }}" aria-label="Personalizar perfil">
                <x-avatar :user="$user" :small="! $large" draggable="false" />
                <span class="avatar-picker-edit" aria-hidden="true"><x-ui-icon name="edit" /></span>
            </a>
        @else
            <a href="{{ route('users.show', $user->username) }}" aria-label="Perfil de {{ $user->name }}">
                <x-avatar :user="$user" :small="! $large" draggable="false" />
            </a>
        @endif
        <a href="{{ route('users.show', $user->username) }}">
            {{ $user->name }}@if($user->role !== \App\Models\User::ROLE_USER || $previewRoleLabel)<span class="sr-only"> ({{ $previewRoleLabel ?? $user->roleLabel() }})</span>@endif
        </a>
    @else
        <span>Cuenta eliminada</span>
    @endif
</span>
