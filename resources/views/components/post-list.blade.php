@props(['posts'])
<ul class="post-list publication-list">
    @forelse($posts as $post)
        <li class="post-row">
            <div class="post-row-content">
                <h3><a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a></h3>
                <div class="post-meta post-row-meta">
                    <span>{{ \App\Models\Post::TYPE_LABELS[$post->type] }}</span>
                    <a href="{{ route('home', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a>
                    <x-author :user="$post->author" />
                    <time datetime="{{ $post->created_at?->toAtomString() }}">{{ $post->created_at?->format('d/m/Y') }}</time>
                </div>
                @if($post->tags->isNotEmpty())
                    <ul class="post-row-tags" aria-label="Etiquetas">
                        @foreach($post->tags as $tag)
                            <li><a href="{{ route('home', ['tag' => $tag->key]) }}">{{ $tag->name }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            @if($post->closed_at || ($post->accepted_answers_exists ?? false) || ($post->answers_count ?? 0) || ($post->likes_count ?? 0) || ($post->comments_count ?? 0))
                <div class="post-row-activity">
                    @if($post->accepted_answers_exists ?? false)<span class="resolved icon-label"><x-ui-icon name="check" /> Resuelta</span>@endif
                    @if($post->closed_at)<span>Cerrada</span>@endif
                    @if($post->answers_count ?? 0)<span class="icon-label"><x-ui-icon name="reply" /> {{ $post->answers_count }} {{ $post->answers_count == 1 ? 'respuesta' : 'respuestas' }}</span>@endif
                    @if($post->comments_count ?? 0)<span class="icon-label"><x-ui-icon name="comment" /> {{ $post->comments_count }} {{ $post->comments_count == 1 ? 'comentario' : 'comentarios' }}</span>@endif
                    @if($post->likes_count ?? 0)<span class="icon-label"><x-ui-icon name="heart" /> {{ $post->likes_count }} Me gusta</span>@endif
                </div>
            @endif
        </li>
    @empty
        <li class="muted">No hay publicaciones para mostrar.</li>
    @endforelse
</ul>
{{ $posts->links() }}
