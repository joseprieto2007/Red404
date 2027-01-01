@props(['title'])
<x-layout :title="$title">
    <div class="admin-nav-shell">
        <input class="admin-nav-toggle" type="checkbox" id="admin-nav-toggle" aria-label="Mostrar u ocultar el menú de moderación">
        <label class="admin-nav-summary" for="admin-nav-toggle">
            <span>Menú de moderación</span>
            <span class="admin-nav-chevron" aria-hidden="true"></span>
        </label>
        <nav class="admin-nav profile-tabs" aria-label="Herramientas de moderación">
            <a href="{{ route('admin.reports') }}" @if(request()->routeIs('admin.reports*')) aria-current="page" @endif>
                Reportes @if(($adminNavCounts['reports'] ?? 0) > 0)<span class="admin-nav-count">{{ $adminNavCounts['reports'] }}</span>@endif
            </a>
            <a href="{{ route('admin.posts') }}" @if(request()->routeIs('admin.posts*') || request()->routeIs('admin.target*')) aria-current="page" @endif>
                Publicaciones
            </a>
            <a href="{{ route('admin.users') }}" @if(request()->routeIs('admin.users*')) aria-current="page" @endif>
                Cuentas
            </a>
            <a href="{{ route('admin.appeals') }}" @if(request()->routeIs('admin.appeals*')) aria-current="page" @endif>
                Apelaciones @if(($adminNavCounts['appeals'] ?? 0) > 0)<span class="admin-nav-count">{{ $adminNavCounts['appeals'] }}</span>@endif
            </a>
            <a href="{{ route('admin.history') }}" @if(request()->routeIs('admin.history*')) aria-current="page" @endif>
                Historial @if(($adminNavCounts['history'] ?? 0) > 0)<span class="admin-nav-count">{{ $adminNavCounts['history'] }}</span>@endif
            </a>
            @can('administer', \App\Models\User::class)
                <a href="{{ route('admin.catalog.index', 'categories') }}" @if(request()->routeIs('admin.catalog.*') && request()->route('catalog') === 'categories') aria-current="page" @endif>Categorías</a>
                <a href="{{ route('admin.catalog.index', 'tags') }}" @if(request()->routeIs('admin.catalog.*') && request()->route('catalog') === 'tags') aria-current="page" @endif>Etiquetas</a>
                <a href="{{ route('admin.badges') }}" @if(request()->routeIs('admin.badges*') || request()->routeIs('admin.badge-families*')) aria-current="page" @endif>Insignias</a>
                <a href="{{ route('admin.roles') }}" @if(request()->routeIs('admin.roles*')) aria-current="page" @endif>Roles y permisos</a>
            @endcan
        </nav>
    </div>
    @if(request()->routeIs('admin.target*'))
        <div class="admin-target-layout">
            <h1>{{ $title }}</h1>
            {{ $slot }}
        </div>
    @elseif(request()->routeIs('admin.posts'))
        <div class="admin-page-heading">
            <h1>{{ $title }}</h1>
            @if(auth()->user()?->mayParticipate('publish'))
                <a class="button primary icon-label" href="{{ route('posts.create') }}"><x-ui-icon name="plus" /> Crear publicación</a>
            @elseif(auth()->user()?->hasVerifiedEmail() === false)
                <a class="button primary icon-label" href="{{ route('posts.create') }}" data-verification-required
                    data-verification-url="{{ route('verification.notice') }}" data-email-url="{{ route('account.edit', ['section' => 'correo']) }}">
                    <x-ui-icon name="plus" /> Crear publicación
                </a>
            @endif
        </div>
        {{ $slot }}
    @elseif(request()->routeIs('admin.users'))
        <div class="admin-page-heading">
            <h1>{{ $title }}</h1>
            @if(auth()->user()?->isAdministrator())
                <a class="button primary icon-label" href="{{ route('admin.users.create') }}"><x-ui-icon name="plus" /> Crear cuenta</a>
            @endif
        </div>
        {{ $slot }}
    @elseif(request()->routeIs('admin.catalog.index') && in_array(request()->route('catalog'), ['categories', 'tags'], true))
        <div class="admin-page-heading">
            <h1>{{ $title }}</h1>
            <a class="button primary icon-label" href="{{ route('admin.catalog.create', request()->route('catalog')) }}"><x-ui-icon name="plus" /> Crear {{ request()->route('catalog') === 'categories' ? 'categoría' : 'etiqueta' }}</a>
        </div>
        {{ $slot }}
    @elseif(request()->routeIs('admin.badges*') || request()->routeIs('admin.badge-families*'))
        @include('admin.partials.badge-section-header')
        {{ $slot }}
    @elseif(request()->routeIs('admin.roles'))
        <div class="admin-page-heading">
            <h1>{{ $title }}</h1>
            <a class="button primary icon-label" href="{{ route('admin.roles.create') }}"><x-ui-icon name="plus" /> Crear rol</a>
        </div>
        {{ $slot }}
    @else
        <h1>{{ $title }}</h1>
        {{ $slot }}
    @endif
</x-layout>
