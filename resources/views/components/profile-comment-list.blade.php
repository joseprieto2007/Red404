@props(['comments'])

<ul class="profile-comment-list">
    @forelse($comments as $comment)
        <li class="profile-comment-row">
            <div class="profile-comment-kicker">
                <span>{{ $comment->is_answer ? 'Solución en' : 'Comentario en' }}</span>
                <time datetime="{{ $comment->created_at?->toAtomString() }}">{{ $comment->created_at?->format('d/m/Y') }}</time>
                @if($comment->is_answer)
                    <span class="profile-comment-status">Solución aceptada</span>
                @endif
            </div>
            <h3>
                <a href="{{ route('posts.show', $comment->post_id) }}#comment-{{ $comment->id }}">
                    {{ $comment->post?->title }}
                </a>
            </h3>
            <blockquote class="profile-comment-excerpt">{{ \Illuminate\Support\Str::limit($comment->body, 160) }}</blockquote>
            <a class="profile-comment-link" href="{{ route('posts.show', $comment->post_id) }}#comment-{{ $comment->id }}">
                Ver conversación
            </a>
        </li>
    @empty
        <li class="muted">Todavía no hay actividad pública.</li>
    @endforelse
</ul>
