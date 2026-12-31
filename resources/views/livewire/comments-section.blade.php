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
                            <textarea wire:model="body" id="comment-body-{{ $answer?->id ?? 'post' }}" maxlength="1000" rows="2" required data-autosize data-autofocus></textarea>
                            <small>Hasta 1 000 caracteres. Admite enlaces y <code>`código`</code>.</small>
                            @error('body')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="primary icon-label" wire:loading.attr="disabled"><x-ui-icon name="send" /> Publicar comentario</button>
                    </form>
                @endif
            </div>
        @elseif($verificationRequired)
            <div class="discussion-compose">
                <button type="button" class="discussion-action icon-label" data-verification-required
                    data-verification-url="{{ route('verification.notice') }}" data-email-url="{{ route('account.edit', ['section' => 'correo']) }}"
                    aria-label="Verifica tu correo para comentar">
                    <x-ui-icon name="comment" /> Comentar
                </button>
            </div>
        @elseif(auth()->guest())
            <div class="discussion-compose">
                <a class="discussion-action icon-label" href="{{ route('login') }}" aria-label="Inicia sesión para comentar">
                    <x-ui-icon name="comment" /> Comentar
                </a>
            </div>
        @endif
        <div class="discussion-list-skeleton" wire:loading.flex wire:target="gotoPage,previousPage,nextPage,setPage" aria-hidden="true">
            @for($skeletonIndex = 0; $skeletonIndex < 3; $skeletonIndex++)
                <article class="skeleton-comment-row">
                    <span class="skeleton-block skeleton-meta-line"></span>
                    <span class="skeleton-block skeleton-line"></span>
                    <span class="skeleton-block skeleton-line skeleton-line-short"></span>
                </article>
            @endfor
        </div>
        <div wire:loading.remove wire:target="gotoPage,previousPage,nextPage,setPage">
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
        </div>
    </section>
</div>
