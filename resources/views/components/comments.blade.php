@props(['post', 'comments', 'answer' => null])
@inject('commentText', \App\Support\CommentText::class)
<section class="reading discussion-section" id="comentarios" aria-labelledby="comments-heading">
    <h2 id="comments-heading">{{ $answer ? 'Comentarios sobre la respuesta' : 'Comentarios' }}</h2>
    @can('reply', $post)
        <details class="discussion-compose" @if(old('body') !== null || $errors->has('body')) open @endif>
            <summary class="discussion-action icon-label"><x-ui-icon name="comment" /> Comentar</summary>
            <form action="{{ $answer ? route('answers.comments.store', [$post, $answer]) : route('comments.store', $post) }}" method="post" class="form-stack comment-composer">
                @csrf
                <div>
                    <label for="comment-body">Tu comentario</label>
                    <textarea name="body" id="comment-body" maxlength="1000" rows="3" required data-autosize>{{ old('body') }}</textarea>
                    <small>Hasta 1 000 caracteres. Admite enlaces y <code>`código`</code>.</small>
                </div>
                <button type="submit" class="primary icon-label"><x-ui-icon name="send" /> Publicar comentario</button>
            </form>
        </details>
    @endcan
    <ul class="comment-list">
        @forelse($comments as $comment)
            <li id="comment-{{ $comment->id }}">
                <div class="post-meta">
                    <x-author :user="$comment->author" />
                    <time datetime="{{ $comment->created_at?->toAtomString() }}">{{ $comment->created_at?->format('d/m/Y H:i') }} UTC</time>
                    @if($comment->edited_at)<span>Editado</span>@endif
                </div>
                <p class="rich-text whitespace-pre-wrap">{{ $commentText->render($comment->body) }}</p>
                @if(auth()->user()?->isActive())
                    <div class="discussion-actions" aria-label="Acciones del comentario" role="group">
                        @can('update', [$comment, $post])
                            <a class="discussion-action icon-label" href="{{ route('comments.edit', [$post, $comment]) }}"><x-ui-icon name="edit" /> Editar comentario</a>
                            <form action="{{ route('comments.destroy', [$post, $comment]) }}" method="post" data-confirm="¿Retirar este comentario?" data-confirm-danger="true">
                                @csrf @method('DELETE')
                                <button type="submit" class="discussion-action icon-label danger"><x-ui-icon name="trash" /> Retirar comentario</button>
                            </form>
                        @endcan
                        <x-report :target="$comment->id" kind="comment" />
                    </div>
                @endif
            </li>
        @empty
            <li class="muted">Todavía no hay comentarios.</li>
        @endforelse
    </ul>
    {{ $comments->links() }}
</section>
