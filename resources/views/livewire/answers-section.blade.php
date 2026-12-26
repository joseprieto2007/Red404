@inject('documents', \App\Support\RichDocument::class)
<div>
    <section class="reading discussion-section" aria-labelledby="respuestas">
        <div class="responses-heading">
            <h2 id="respuestas">{{ $focused ? 'Respuesta a la pregunta' : 'Respuestas' }}</h2>
            @unless($focused)
                <span class="muted">{{ $answers->total() }} {{ $answers->total() === 1 ? 'respuesta' : 'respuestas' }}</span>
            @endunless
        </div>
        @if($focused)
            <p><a href="{{ route('posts.show', $post) }}#respuestas">Ver todas las respuestas</a></p>
        @elseif($verificationRequired)
            <div class="discussion-compose">
                <button type="button" class="discussion-action icon-label" data-verification-required
                    data-verification-url="{{ route('verification.notice') }}" data-email-url="{{ route('account.edit', ['section' => 'correo']) }}"
                    aria-label="Verifica tu correo para responder">
                    <x-ui-icon name="reply" /> Responder
                </button>
            </div>
        @elseif($canAnswer)
            <div class="discussion-compose">
                <button type="button" class="discussion-action icon-label" wire:click="$toggle('composerOpen')"
                    aria-expanded="{{ $composerOpen ? 'true' : 'false' }}" aria-controls="answer-composer">
                    <x-ui-icon name="reply" /> Responder
                </button>
                @if($composerOpen)
                    <form wire:submit="publishAnswer" class="form-stack" id="answer-composer">
                        <div wire:ignore>
                            <x-editor bind="document" />
                        </div>
                        @error('document')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        <button type="submit" class="primary icon-label"><x-ui-icon name="send" /> Publicar respuesta</button>
                    </form>
                @endif
            </div>
        @endif
        <div class="discussion-list-skeleton" wire:loading.flex wire:target="gotoPage,previousPage,nextPage,setPage" aria-hidden="true">
            @for($skeletonIndex = 0; $skeletonIndex < 2; $skeletonIndex++)
                <article class="answer-row skeleton-discussion-row">
                    <span class="skeleton-block skeleton-meta-line"></span>
                    <span class="skeleton-block skeleton-title"></span>
                    <span class="skeleton-block skeleton-line"></span>
                    <span class="skeleton-block skeleton-line skeleton-line-short"></span>
                </article>
            @endfor
        </div>
        <div wire:loading.remove wire:target="gotoPage,previousPage,nextPage,setPage">
            @forelse($answers as $answer)
                <article id="answer-{{ $answer->id }}" class="answer-row" wire:key="answer-{{ $answer->id }}">
                <div class="post-meta">
                    @if($accepted === $answer->id)<span class="resolved icon-label"><x-ui-icon name="check" /> Solución aceptada</span>@endif
                    <x-author :user="$answer->author" />
                    <a href="{{ route('answers.show', [$post, $answer]) }}" title="Enlace a la respuesta">
                        <time datetime="{{ $answer->created_at?->toAtomString() }}">{{ $answer->created_at?->format('d/m/Y H:i') }} UTC</time>
                    </a>
                    @if($answer->edited_at)<span>Editada el {{ $answer->edited_at->format('d/m/Y') }}</span>@endif
                </div>
                <div class="rich-text">{{ $documents->render($answer->document) }}</div>
                @php($canLikeAnswer = auth()->user()?->mayParticipate('like') && auth()->id() !== $answer->author_id)
                @php($likedAnswer = $answer->liked ?? false)
                <div class="discussion-actions" aria-label="Acciones de la respuesta" role="group">
                    @if($canLikeAnswer)
                        <button type="button" class="discussion-action action-like icon-label" wire:click="toggleAnswerLike({{ $answer->id }})"
                            aria-pressed="{{ $likedAnswer ? 'true' : 'false' }}"
                            aria-label="{{ $likedAnswer ? 'Quitar Me gusta' : 'Dar Me gusta' }}">
                            <x-ui-icon name="heart" /> Me gusta
                        </button>
                    @elseif(auth()->guest())
                        <a class="discussion-action action-like icon-label" href="{{ route('login') }}"
                            aria-label="Inicia sesión para dar Me gusta">
                            <x-ui-icon name="heart" /> Me gusta @if($answer->likes_count)<span class="action-count">{{ $answer->likes_count }}</span>@endif
                        </a>
                    @elseif($answer->likes_count)
                        <span class="discussion-count icon-label"><x-ui-icon name="heart" /> {{ $answer->likes_count }} Me gusta</span>
                    @endif
                    @if(! $focused && ($answer->comments_count || auth()->user()?->can('reply', $post) || auth()->guest()))
                        @if(auth()->guest() && ! $answer->comments_count)
                            <a class="discussion-action icon-label" href="{{ route('login') }}" aria-label="Inicia sesión para comentar">
                                <x-ui-icon name="comment" /> Comentar
                            </a>
                        @else
                            <button type="button" class="discussion-action icon-label"
                                wire:click="toggleComments({{ $answer->id }})"
                                aria-expanded="{{ isset($openComments[$answer->id]) ? 'true' : 'false' }}"
                                aria-controls="comentarios-{{ $answer->id }}">
                                <x-ui-icon name="comment" />
                                {{ $answer->comments_count ? $answer->comments_count.' '.($answer->comments_count == 1 ? 'comentario' : 'comentarios') : 'Comentar' }}
                            </button>
                        @endif
                    @endif
                    @can('solve', $post)
                        <button type="button" @class(['discussion-action', 'action-solution', 'icon-label', 'is-active' => $accepted === $answer->id]) wire:click="toggleSolution({{ $answer->id }})"
                            aria-pressed="{{ $accepted === $answer->id ? 'true' : 'false' }}">
                            <x-ui-icon name="check" /> {{ $accepted === $answer->id ? 'Retirar solución' : 'Aceptar como solución' }}
                        </button>
                    @endcan
                    @can('update', [$answer, $post])
                        <a class="discussion-action icon-label" href="{{ route('answers.edit', [$post, $answer]) }}"><x-ui-icon name="edit" /> Editar respuesta</a>
                        @if($focused)
                            @can('delete', [$answer, $post])
                                <button type="button" class="discussion-action danger icon-label" wire:click="deleteAnswer({{ $answer->id }})"
                                    wire:confirm="¿Retirar esta respuesta?">
                                    <x-ui-icon name="trash" /> Retirar respuesta
                                </button>
                            @endcan
                        @endif
                    @endcan
                    <button type="button" class="discussion-action icon-label" data-copy-link="{{ route('answers.show', [$post, $answer]) }}">
                        <x-ui-icon name="link" /> <span data-copy-label>Copiar enlace</span>
                    </button>
                    <livewire:report-button :kind="'answer'" :target="$answer->id"
                        :reported="in_array($answer->id, $reportedAnswerIds, true)" wire:key="report-answer-{{ $answer->id }}" />
                </div>
                @if($focused || isset($openComments[$answer->id]))
                    <livewire:comments-section :post-id="$post->id" :answer-id="$answer->id" :nested="true"
                        :start-composer="$composerAnswerId === $answer->id"
                        :section-id="$focused ? 'comentarios' : 'comentarios-'.$answer->id"
                        wire:key="answer-comments-{{ $answer->id }}" />
                @endif
                </article>
            @empty
                <p class="muted">Todavía no hay respuestas.</p>
            @endforelse
            @if(! $focused)
                {{ $answers->links() }}
            @endif
        </div>
    </section>
</div>
