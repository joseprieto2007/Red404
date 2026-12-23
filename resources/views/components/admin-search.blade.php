@props(['label' => 'Buscar', 'url'])
<form method="get" action="{{ $url }}" class="filters" role="search">
    <div class="filter-search">
        <label for="staff-search">{{ $label }}</label>
        <input type="search" id="staff-search" name="q" maxlength="120" value="{{ request()->string('q') }}">
    </div>
    {{ $slot }}
    <button type="submit">Buscar</button>
</form>
