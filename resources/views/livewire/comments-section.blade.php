<div>
    <section @class(['reading', 'discussion-section' => ! $nested, 'answer-comments' => $nested]) id="{{ $sectionId }}"
        @if($nested) aria-label="Comentarios de la respuesta" @else aria-labelledby="comments-heading" @endif>
        @unless($nested)
            <h2 id="comments-heading">Comentarios</h2>
        @endunless
        @if($canReply)
            <div class="discussion-compose">
                <button type="button" class="discussion-action icon-label" wire:click="$toggle('composerOpen')"
                    aria-expanded="{{ $composerOpen ? 'true' : 'false' }}" aria-controls="comment-composer-{{ $answer?->id ?? 'post' }}">
                    <x-ui-icon name="comment" /> Comentar
                </button>
                @if($composerOpen)
                    <form wire:submit="publishComment" class="form-stack comment-composer" id="comment-composer-{{ $answer?->id ?? 'post' }}">
                        <div>
                            <label for="comment-body-{{ $answer?->id ?? 'post' }}">Tu comentario</label>
                            <textarea wire:model="body" id="comment-body-{{ $answer?->id ?? 'post' }}" maxlength="1000" rows="3" required></textarea>
                            <small>Hasta 1 000 caracteres. Admite enlaces y <code>`código`</code>.</small>
                            @error('body')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="primary icon-label"><x-ui-icon name="send" /> Publicar comentario</button>
                    </form>
                @endif
            </div>
        @endif
        @if($comments->isNotEmpty() || ! $nested)
            <ul class="comment-list">
                @forelse($comments as $comment)
                <li id="comment-{{ $comment->id }}" wire:key="comment-{{ $comment->id }}">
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
                                <button type="button" class="discussion-action danger icon-label" wire:click="deleteComment({{ $comment->id }})"
                                    wire:confirm="¿Retirar este comentario?">
                                    <x-ui-icon name="trash" /> Retirar comentario
                                </button>
                            @endcan
                            <livewire:report-button :kind="'comment'" :target="$comment->id" wire:key="report-comment-{{ $comment->id }}" />
                        </div>
                    @endif
                </li>
                @empty
                    <li class="muted">Todavía no hay comentarios.</li>
                @endforelse
            </ul>
        @endif
        {{ $comments->links() }}
    </section>
</div>
