@php($childReplies = $replyChildren[$comment->id] ?? [])
<li id="comment-{{ $comment->id }}" wire:key="comment-{{ $comment->id }}" @class(['is-answer' => $comment->is_answer])>
    <div class="post-meta">
        @if($comment->is_answer)<span class="resolved icon-label"><x-ui-icon name="check" /> Solución</span>@endif
        <x-author :user="$comment->author" />
        <time datetime="{{ $comment->created_at?->toAtomString() }}">{{ $comment->created_at?->format('d/m/Y H:i') }} UTC</time>
        @if($comment->edited_at)<span>Editado</span>@endif
    </div>
    <p class="rich-text whitespace-pre-wrap">{{ $commentText->render($comment->body) }}</p>
    @if(auth()->user()?->isActive())
        <div class="discussion-actions" aria-label="{{ $isReply ? 'Acciones de la respuesta' : 'Acciones del comentario' }}" role="group">
            @if($canReply)
                <button type="button" class="discussion-action icon-label" wire:click="startReply({{ $comment->id }})"
                    aria-expanded="{{ $replyingTo === $comment->id ? 'true' : 'false' }}"
                    aria-controls="reply-composer-{{ $comment->id }}">
                        <x-ui-icon name="reply" /> Responder
                </button>
            @endif
            @can('markAnswer', [$comment, $post])
                <button type="button" @class(['discussion-action', 'action-solution', 'danger' => $comment->is_answer, 'icon-label'])
                    wire:click="toggleAnswer({{ $comment->id }})"
                    aria-pressed="{{ $comment->is_answer ? 'true' : 'false' }}">
                    <x-ui-icon name="check" /> {{ $comment->is_answer ? 'Quitar solución' : 'Marcar como solución' }}
                </button>
            @endcan
            @can('update', [$comment, $post])
                <a class="discussion-action icon-label" href="{{ route('comments.edit', [$post, $comment]) }}"><x-ui-icon name="edit" /> Editar comentario</a>
                <button type="button" class="discussion-action danger icon-label" wire:click="deleteComment({{ $comment->id }})"
                    data-confirm="¿Retirar este comentario?" data-confirm-danger="true">
                    <x-ui-icon name="trash" /> Retirar comentario
                </button>
            @endcan
            <livewire:report-button :kind="'comment'" :target="$comment->id"
                :reported="in_array($comment->id, $reportedCommentIds, true)" wire:key="report-comment-{{ $comment->id }}" />
        </div>
    @elseif($verificationRequired)
        <div class="discussion-actions" aria-label="{{ $isReply ? 'Acciones de la respuesta' : 'Acciones del comentario' }}" role="group">
            <button type="button" class="discussion-action icon-label" data-verification-required
                data-verification-url="{{ route('verification.notice') }}" data-email-url="{{ route('account.edit', ['section' => 'correo']) }}"
                aria-label="Verifica tu correo para responder">
                <x-ui-icon name="reply" /> Responder
            </button>
            <livewire:report-button :kind="'comment'" :target="$comment->id"
                :reported="in_array($comment->id, $reportedCommentIds, true)" wire:key="report-comment-{{ $comment->id }}" />
        </div>
    @elseif(auth()->guest())
        <div class="discussion-actions" aria-label="{{ $isReply ? 'Acciones de la respuesta' : 'Acciones del comentario' }}" role="group">
            @if(! $post->closed_at)
                <a class="discussion-action icon-label" href="{{ route('login') }}" aria-label="Inicia sesión para responder">
                    <x-ui-icon name="reply" /> Responder
                </a>
            @endif
            <a class="discussion-action action-report icon-label" href="{{ route('login') }}" aria-label="Inicia sesión para reportar">
                <x-ui-icon name="flag" /> Reportar
            </a>
        </div>
    @elseif($canReply)
        <div class="discussion-actions" aria-label="{{ $isReply ? 'Acciones de la respuesta' : 'Acciones del comentario' }}" role="group">
            <button type="button" class="discussion-action icon-label" wire:click="startReply({{ $comment->id }})"
                aria-expanded="{{ $replyingTo === $comment->id ? 'true' : 'false' }}"
                aria-controls="reply-composer-{{ $comment->id }}">
                <x-ui-icon name="reply" /> Responder
            </button>
        </div>
    @endif
    @if($canReply && $replyingTo === $comment->id)
        <form wire:submit="publishReply({{ $comment->id }})" class="form-stack comment-composer comment-reply" id="reply-composer-{{ $comment->id }}">
            <div>
                <label for="reply-body-{{ $comment->id }}">Tu respuesta</label>
                <textarea wire:model="body" id="reply-body-{{ $comment->id }}" maxlength="1000" rows="2" required data-autosize data-autofocus></textarea>
                <small>Hasta 1 000 caracteres. Admite enlaces y <code>`código`</code>.</small>
                @error('body')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="discussion-actions">
                <button type="submit" class="primary icon-label" wire:loading.attr="disabled"><x-ui-icon name="send" /> Publicar respuesta</button>
                <button type="button" class="discussion-action" wire:click="cancelReply">Cancelar</button>
            </div>
        </form>
    @endif
    @if(count($childReplies) > 0)
        <input class="comment-replies-toggle" type="checkbox" id="replies-{{ $comment->id }}"
            @checked($expandedRepliesFor === $comment->id)>
        <label class="comment-replies-label" for="replies-{{ $comment->id }}">
            <span class="comment-replies-chevron" aria-hidden="true">⌄</span>
            <span class="comment-replies-show">{{ count($childReplies) }} {{ count($childReplies) === 1 ? 'respuesta' : 'respuestas' }}</span>
            <span class="comment-replies-hide">Ocultar respuestas</span>
        </label>
        <ul class="comment-list comment-replies" aria-label="{{ $isReply ? 'Respuestas a esta respuesta' : 'Respuestas al comentario' }}">
            @foreach($childReplies as $child)
                @include('livewire.comment-item', ['comment' => $child, 'isReply' => true])
            @endforeach
        </ul>
    @endif
</li>
