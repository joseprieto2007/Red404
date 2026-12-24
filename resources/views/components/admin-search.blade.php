@props(['label' => 'Buscar', 'url'])
<form method="get" action="{{ $url }}" class="filters" role="search">
    <div class="filter-search">
        <label for="staff-search">{{ $label }}</label>
        <span class="search-field">
            <x-ui-icon name="search" />
            <input type="search" id="staff-search" name="q" maxlength="120" value="{{ request()->string('q') }}">
        </span>
    </div>
    {{ $slot }}
    <button class="primary" type="submit">Buscar</button>
</form>
