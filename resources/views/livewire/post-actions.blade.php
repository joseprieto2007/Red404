<div class="post-actions-layout">
    <div class="discussion-actions" aria-label="Acciones de la publicación" role="group">
    @if(auth()->user()?->isAdministrator())
        <x-post-pin-dialog :post="$post" button-class="discussion-action" button-text="{{ $post->pinned_until?->isFuture() ? 'Editar fijado' : 'Fijar' }}" />
    @endif
    @if($canLike && auth()->id() !== $post->author_id)
        <button type="button" class="discussion-action action-like icon-label" wire:click="toggleLike"
            aria-pressed="{{ $liked ? 'true' : 'false' }}"
            aria-label="{{ $liked ? 'Quitar Me gusta' : 'Dar Me gusta' }}">
            <span class="action-icon"><x-ui-icon name="heart" /></span> Me gusta
        </button>
    @elseif(auth()->guest())
        <a class="discussion-action action-like icon-label" href="{{ route('login') }}"
            aria-label="Inicia sesión para dar Me gusta">
            <x-ui-icon name="heart" /> Me gusta @if($post->likes_count)<span class="action-count">{{ $post->likes_count }}</span>@endif
        </a>
    @elseif($post->likes_count)
        <span class="discussion-count icon-label"><x-ui-icon name="heart" /> {{ $post->likes_count }} Me gusta</span>
    @endif
    @if($canBookmark)
        <button type="button" class="discussion-action action-bookmark icon-label" wire:click="toggleBookmark"
            aria-pressed="{{ $saved ? 'true' : 'false' }}"
            aria-label="{{ $saved ? 'Quitar de guardados' : 'Guardar publicación' }}">
            <span class="action-icon"><x-ui-icon name="bookmark" /></span> {{ $saved ? 'Guardado' : 'Guardar' }}
        </button>
    @elseif(auth()->guest())
        <a class="discussion-action action-bookmark icon-label" href="{{ route('login') }}"
            aria-label="Inicia sesión para guardar esta publicación">
            <x-ui-icon name="bookmark" /> Guardar
        </a>
    @endif
    @can('delete', $post)
        <form action="{{ route('posts.destroy', $post) }}" method="post"
            data-confirm="¿Eliminar definitivamente esta publicación? Esta acción no se puede deshacer."
            data-confirm-danger="true" data-confirm-input="reason">
            @csrf @method('DELETE')
            <button class="discussion-action danger icon-label" type="submit">
                <x-ui-icon name="trash" /> Eliminar definitivamente
            </button>
        </form>
    @endcan
    @can('update', $post)
        <a class="discussion-action icon-label" href="{{ route('posts.edit', $post) }}"><x-ui-icon name="edit" /> Editar publicación</a>
    @endcan
    <button class="discussion-action icon-label" type="button" data-copy-link="{{ route('posts.show', $post) }}">
        <x-ui-icon name="link" /> <span data-copy-label>Copiar enlace</span>
    </button>
    </div>
    <livewire:report-button :kind="'post'" :target="$post->id" :reported="$reported" wire:key="report-post-{{ $post->id }}" />
</div>
