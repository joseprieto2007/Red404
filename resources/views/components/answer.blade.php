@props(['post', 'answer', 'accepted', 'focused'])
@inject('documents', \App\Support\RichDocument::class)
<article id="answer-{{ $answer->id }}" class="answer-row">
    <div class="post-meta">
        @if($accepted)<span class="resolved">Solución aceptada</span>@endif
        <x-author :user="$answer->author" />
        <time datetime="{{ $answer->created_at?->toAtomString() }}">{{ $answer->created_at?->format('d/m/Y H:i') }} UTC</time>
        @if($answer->edited_at)<span>Editada el {{ $answer->edited_at->format('d/m/Y') }}</span>@endif
        <a href="{{ route('answers.show', [$post, $answer]) }}">Enlace a la respuesta</a>
    </div>
    <div class="rich-text">{{ $documents->render($answer->document) }}</div>
    <div class="flex flex-wrap items-center gap-2">
        <x-like-button :route="route('answers.like', [$post, $answer])" :liked="$answer->liked ?? false" :count="$answer->likes_count" :owner-id="$answer->author_id" />
        <a href="{{ route('answers.show', [$post, $answer]) }}#comentarios">{{ $answer->comments_count }} comentarios</a>
        <button type="button" data-copy-link="{{ route('answers.show', [$post, $answer]) }}">Copiar enlace</button>
        <x-report :target="$answer->id" kind="answer" />
        @can('solve', $post)
            <form action="{{ route('posts.solution', $post) }}" method="post">
                @csrf @method($accepted ? 'DELETE' : 'PUT')
                <input type="hidden" name="answer_id" value="{{ $answer->id }}">
                <button type="submit">{{ $accepted ? 'Retirar solución' : 'Aceptar como solución' }}</button>
            </form>
        @endcan
        @can('update', [$answer, $post])
            <a class="button" href="{{ route('answers.edit', [$post, $answer]) }}">Editar respuesta</a>
            @if($focused)
                @can('delete', [$answer, $post])
                    <form action="{{ route('answers.destroy', [$post, $answer]) }}" method="post" data-confirm="¿Retirar esta respuesta?">
                        @csrf @method('DELETE')
                        <button type="submit" class="danger">Retirar respuesta</button>
                    </form>
                @endcan
            @endif
        @endcan
    </div>
</article>
