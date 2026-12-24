<div>
    <section @class(['reading', 'discussion-section' => ! $nested, 'answer-comments' => $nested]) id="{{ $sectionId }}"
        @if($nested) aria-label="Comentarios de la respuesta" @else aria-labelledby="comments-heading" @endif>
        @unless($nested)
            <h2 id="comments-heading">Comentarios <span class="discussion-count">({{ $commentsCount }})</span></h2>
        @endunless
        @if($canReply)
            <div class="discussion-compose">
                <button type="button" class="discussion-action icon-label" wire:click="toggleComposer"
                    aria-expanded="{{ $composerOpen ? 'true' : 'false' }}" aria-controls="comment-composer-{{ $answer?->id ?? 'post' }}">
                    <x-ui-icon name="comment" /> Comentar
                </button>
                @if($composerOpen)
                    <form wire:submit="publishComment" class="form-stack comment-composer" id="comment-composer-{{ $answer?->id ?? 'post' }}">
                        <div>
                            <label for="comment-body-{{ $answer?->id ?? 'post' }}">Tu comentario</label>
                            <textarea wire:model="body" id="comment-body-{{ $answer?->id ?? 'post' }}" maxlength="1000" rows="3" required data-autosize></textarea>
                            <small>Hasta 1 000 caracteres. Admite enlaces y <code>`código`</code>.</small>
                            @error('body')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="primary icon-label" wire:loading.attr="disabled"><x-ui-icon name="send" /> Publicar comentario</button>
                    </form>
                @endif
            </div>
        @elseif(auth()->guest())
            <div class="discussion-compose">
                <a class="discussion-action icon-label" href="{{ route('login') }}" aria-label="Inicia sesión para comentar">
                    <x-ui-icon name="comment" /> Comentar
                </a>
            </div>
        @endif
        @if($comments->isNotEmpty() || ! $nested)
            <ul class="comment-list">
                @forelse($comments as $comment)
                    @include('livewire.comment-item', ['comment' => $comment, 'isReply' => false])
                @empty
                    <li class="muted">Todavía no hay comentarios.</li>
                @endforelse
            </ul>
        @endif
        {{ $comments->links() }}
    </section>
</div>
