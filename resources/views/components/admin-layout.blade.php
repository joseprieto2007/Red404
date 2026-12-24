@props(['title'])
<x-layout :title="$title">
    <nav class="admin-nav profile-tabs" aria-label="Herramientas de moderación">
        <a href="{{ route('admin.reports') }}" @if(request()->routeIs('admin.reports*')) aria-current="page" @endif>Reportes</a>
        <a href="{{ route('admin.posts') }}" @if(request()->routeIs('admin.posts*') || request()->routeIs('admin.target*')) aria-current="page" @endif>Publicaciones</a>
        <a href="{{ route('admin.users') }}" @if(request()->routeIs('admin.users*')) aria-current="page" @endif>Cuentas</a>
        <a href="{{ route('admin.history') }}" @if(request()->routeIs('admin.history*')) aria-current="page" @endif>Historial</a>
        @can('administer', \App\Models\User::class)
            <a href="{{ route('admin.catalog.index', 'categories') }}" @if(request()->routeIs('admin.catalog.*') && request()->route('catalog') === 'categories') aria-current="page" @endif>Categorías</a>
            <a href="{{ route('admin.catalog.index', 'tags') }}" @if(request()->routeIs('admin.catalog.*') && request()->route('catalog') === 'tags') aria-current="page" @endif>Etiquetas</a>
            <a href="{{ route('admin.roles') }}" @if(request()->routeIs('admin.roles*')) aria-current="page" @endif>Roles y permisos</a>
        @endcan
    </nav>
    @if(request()->routeIs('admin.target*'))
        <div class="admin-target-layout">
            <h1>{{ $title }}</h1>
            {{ $slot }}
        </div>
    @else
        <h1>{{ $title }}</h1>
        {{ $slot }}
    @endif
</x-layout>
