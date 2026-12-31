@props(['action', 'entry' => null])
@php($key = $entry?->id ?? 'new')
<form method="post" action="{{ $action }}" class="form-stack">
    @csrf
    @if($entry) @method('PATCH') @endif
    <div><label for="catalog-name-{{ $key }}">Nombre</label><input id="catalog-name-{{ $key }}" name="name" value="{{ $entry?->name }}" maxlength="100" required></div>
    <input type="hidden" name="is_active" value="0">
    <label><input type="checkbox" name="is_active" value="1" @checked($entry?->is_active ?? true)> Disponible para nuevas asignaciones</label>
    <div><label for="catalog-reason-{{ $key }}">Motivo</label><input id="catalog-reason-{{ $key }}" name="reason" maxlength="1500" required></div>
    <button type="submit">Guardar</button>
</form>
