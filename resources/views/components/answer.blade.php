@props(['post', 'answer', 'accepted', 'focused'])
@inject('documents', \App\Support\RichDocument::class)
<article id="answer-{{ $answer->id }}" class="answer-row">
    <div class="post-meta">
        @if($accepted)<span class="resolved icon-label"><x-ui-icon name="check" /> Solución aceptada</span>@endif
        <x-author :user="$answer->author" />
        <a href="{{ route('answers.show', [$post, $answer]) }}" title="Enlace a la respuesta">
            <time datetime="{{ $answer->created_at?->toAtomString() }}">{{ $answer->created_at?->format('d/m/Y H:i') }} UTC</time>
        </a>
        @if($answer->edited_at)<span>Editada el {{ $answer->edited_at->format('d/m/Y') }}</span>@endif
    </div>
    <div class="rich-text">{{ $documents->render($answer->document) }}</div>
    <div class="discussion-actions" aria-label="Acciones de la respuesta" role="group">
        <x-like-button :route="route('answers.like', [$post, $answer])" :liked="$answer->liked ?? false" :count="$answer->likes_count" :owner-id="$answer->author_id" />
        @if($answer->comments_count || auth()->user()?->can('reply', $post))
            <a class="discussion-action icon-label" href="{{ route('answers.show', [$post, $answer]) }}#comentarios">
                <x-ui-icon name="comment" />
                {{ $answer->comments_count ? $answer->comments_count.' '.($answer->comments_count == 1 ? 'comentario' : 'comentarios') : 'Comentar' }}
            </a>
        @endif
        @can('solve', $post)
            <form action="{{ route('posts.solution', $post) }}" method="post">
                @csrf @method($accepted ? 'DELETE' : 'PUT')
                <input type="hidden" name="answer_id" value="{{ $answer->id }}">
                <button class="discussion-action icon-label" type="submit" aria-pressed="{{ $accepted ? 'true' : 'false' }}">
                    <x-ui-icon name="check" /> {{ $accepted ? 'Retirar solución' : 'Aceptar como solución' }}
                </button>
            </form>
        @endcan
        @can('update', [$answer, $post])
            <a class="discussion-action icon-label" href="{{ route('answers.edit', [$post, $answer]) }}"><x-ui-icon name="edit" /> Editar respuesta</a>
            @if($focused)
                @can('delete', [$answer, $post])
                    <form action="{{ route('answers.destroy', [$post, $answer]) }}" method="post" data-confirm="¿Retirar esta respuesta?" data-confirm-danger="true">
                        @csrf @method('DELETE')
                        <button type="submit" class="discussion-action icon-label danger"><x-ui-icon name="trash" /> Retirar respuesta</button>
                    </form>
                @endcan
            @endif
        @endcan
        <button class="discussion-action icon-label" type="button" data-copy-link="{{ route('answers.show', [$post, $answer]) }}">
            <x-ui-icon name="link" /> <span data-copy-label>Copiar enlace</span>
        </button>
        <x-report :target="$answer->id" kind="answer" />
    </div>
</article>
