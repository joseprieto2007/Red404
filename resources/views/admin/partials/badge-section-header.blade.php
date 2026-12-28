@php($familiesActive = request()->routeIs('admin.badge-families*'))
<div class="badge-section-heading admin-page-heading">
    <h1>Insignias</h1>
    <a class="button primary icon-label" href="{{ route($familiesActive ? 'admin.badge-families.create' : 'admin.badges.create') }}">
        <x-ui-icon name="plus" /> {{ $familiesActive ? 'Crear familia' : 'Crear insignia' }}
    </a>
</div>
<p class="badge-section-description">Administra las insignias, sus condiciones de otorgamiento y sus familias de progresión.</p>
<nav class="badge-subnav" aria-label="Sección de insignias">
    <a href="{{ route('admin.badges') }}" @if(! $familiesActive) aria-current="page" @endif>Todas las insignias</a>
    <a href="{{ route('admin.badge-families') }}" @if($familiesActive) aria-current="page" @endif>Familias</a>
</nav>
