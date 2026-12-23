@props(['post', 'comments', 'answer' => null])
@inject('commentText', \App\Support\CommentText::class)
<section class="reading section-rule" id="comentarios">
    <h2>{{ $answer ? 'Comentarios sobre la respuesta' : 'Comentarios' }}</h2>
    <ul class="comment-list">
        @forelse($comments as $comment)
            <li id="comment-{{ $comment->id }}">
                <div class="post-meta">
                    <x-author :user="$comment->author" />
                    <time datetime="{{ $comment->created_at?->toAtomString() }}">{{ $comment->created_at?->format('d/m/Y H:i') }} UTC</time>
                    @if($comment->edited_at)<span>Editado</span>@endif
                </div>
                <p class="rich-text whitespace-pre-wrap">{{ $commentText->render($comment->body) }}</p>
                <x-report :target="$comment->id" kind="comment" />
                @can('update', [$comment, $post])
                    <div class="flex flex-wrap gap-2">
                        <a class="button" href="{{ route('comments.edit', [$post, $comment]) }}">Editar comentario</a>
                        <form action="{{ route('comments.destroy', [$post, $comment]) }}" method="post" data-confirm="¿Retirar este comentario?">
                            @csrf @method('DELETE')
                            <button type="submit" class="danger">Retirar comentario</button>
                        </form>
                    </div>
                @endcan
            </li>
        @empty
            <li class="muted">Todavía no hay comentarios.</li>
        @endforelse
    </ul>
    {{ $comments->links() }}
    @can('reply', $post)
        <form action="{{ $answer ? route('answers.comments.store', [$post, $answer]) : route('comments.store', $post) }}" method="post" class="form-stack">
            @csrf
            <div>
                <label for="comment-body">Tu comentario</label>
                <textarea name="body" id="comment-body" maxlength="1000" rows="3" required>{{ old('body') }}</textarea>
                <small>Hasta 1 000 caracteres. Puedes usar enlaces y código entre acentos graves: <code>`código`</code>.</small>
            </div>
            <button type="submit">Publicar comentario</button>
        </form>
    @endcan
</section>
