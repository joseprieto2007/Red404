@props([
    'action',
    'options' => [],
    'reason' => false,
    'hours' => false,
    'submitLabel' => 'Aplicar',
])
<form class="bulk-action-bar" data-bulk-form method="post" action="{{ $action }}" hidden>
    @csrf
    @method('PATCH')
    <strong><span data-bulk-count>0</span> seleccionados</strong>
    @if($options !== [])
        <label class="sr-only" for="bulk-action-{{ md5($action) }}">Acción masiva</label>
        <select id="bulk-action-{{ md5($action) }}" name="action" required>
            <option value="">Selecciona una acción</option>
            @foreach($options as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
    @endif
    @if($hours)
        <label class="sr-only" for="bulk-hours-{{ md5($action) }}">Duración en horas</label>
        <input id="bulk-hours-{{ md5($action) }}" name="hours" type="number" min="1" max="8760" value="24" placeholder="Horas">
    @endif
    @if($reason)
        <label class="sr-only" for="bulk-reason-{{ md5($action) }}">Motivo</label>
        <input id="bulk-reason-{{ md5($action) }}" name="reason" maxlength="2000" placeholder="Motivo" required>
    @endif
    <button class="primary" type="submit">{{ $submitLabel }}</button>
</form>
