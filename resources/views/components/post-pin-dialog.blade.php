@props([
    'post',
    'buttonClass' => 'post-pin-button',
    'buttonText' => null,
])
@php($pinDurations = ['24' => '24 horas', '72' => '3 días', '168' => '7 días', '720' => '30 días'])
@php($isPinned = $post->pinned_until?->isFuture())
@php($selectedPinDuration = (string) ($post->pin_duration_hours ?? 24))
@php($selectedIsCustom = ! array_key_exists($selectedPinDuration, $pinDurations))
<button type="button" class="{{ $buttonClass }} icon-label" data-pin-open="#pin-dialog-{{ $post->id }}"
    aria-label="{{ $isPinned ? 'Cambiar duración del pin' : 'Fijar publicación' }}">
    <x-ui-icon name="pin" />{{ $buttonText }}
</button>
<dialog id="pin-dialog-{{ $post->id }}" class="post-pin-dialog">
    @if($isPinned)
        <p class="post-pin-remaining">Restantes<strong>{{ now()->diffForHumans($post->pinned_until, ['parts' => 2, 'short' => true]) }}</strong></p>
    @endif
    <form id="pin-form-{{ $post->id }}" method="post" action="{{ route('admin.posts.pin', $post) }}">
        @csrf
        @method('PATCH')
        <h2>{{ $isPinned ? 'Editar fijado' : 'Fijar publicación' }}</h2>
        <p>¿Por cuánto tiempo quieres fijar este mensaje?</p>
        <div class="post-pin-options">
            @foreach($pinDurations as $hours => $label)
                <label>
                    <input type="radio" name="duration" value="{{ $hours }}" @checked(! $selectedIsCustom && (string) $hours === $selectedPinDuration)>
                    {{ $label }}
                </label>
            @endforeach
            <label>
                <input type="radio" name="duration" value="custom" data-pin-custom-radio @checked($selectedIsCustom)>
                Periodo personalizado
            </label>
            <div class="post-pin-custom-field">
                <label class="sr-only" for="pin-custom-duration-{{ $post->id }}">Duración personalizada en horas</label>
                <input id="pin-custom-duration-{{ $post->id }}" type="number" name="custom_duration"
                    min="1" max="8760" value="{{ $selectedIsCustom ? $selectedPinDuration : '' }}"
                    @disabled(! $selectedIsCustom) data-pin-custom-input>
                <small>En horas</small>
            </div>
        </div>
    </form>
    <form id="unpin-form-{{ $post->id }}" class="post-pin-unpin-form" method="post" action="{{ route('admin.posts.unpin', $post) }}">
        @csrf
        @method('DELETE')
    </form>
    <div class="post-pin-actions">
        @if($isPinned)
            <button type="submit" form="unpin-form-{{ $post->id }}" class="button primary post-pin-unpin">Quitar fijado</button>
        @endif
        <button type="button" class="button" data-pin-close>Cancelar</button>
        <button type="submit" form="pin-form-{{ $post->id }}" class="button primary">{{ $isPinned ? 'Editar periodo' : 'Fijar mensaje' }}</button>
    </div>
</dialog>
