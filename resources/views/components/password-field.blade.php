@props(['name' => 'password', 'label' => 'Contraseña', 'autocomplete' => 'current-password', 'prefix' => ''])
<div {{ $attributes }}>
    <label for="{{ $prefix.$name }}">{{ $label }}</label>
    <div class="flex items-center gap-2">
        <input class="min-w-0 grow" type="password" id="{{ $prefix.$name }}" name="{{ $name }}" autocomplete="{{ $autocomplete }}" required>
        <button type="button" data-password-toggle aria-controls="{{ $prefix.$name }}" aria-pressed="false">Mostrar</button>
    </div>
</div>
