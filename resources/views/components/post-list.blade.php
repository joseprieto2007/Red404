@props(['posts'])
<ul class="post-list">
    @forelse($posts as $post)
        <li>
            <h3><a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a></h3>
            <div class="post-meta">
                <span>{{ \App\Models\Post::TYPE_LABELS[$post->type] }}</span>
                <a href="{{ route('home', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a>
                @foreach($post->tags as $tag)
                    <a class="tag" href="{{ route('home', ['tag' => $tag->key]) }}">{{ $tag->name }}</a>
                @endforeach
                <x-author :user="$post->author" />
                <time datetime="{{ $post->created_at?->toAtomString() }}">{{ $post->created_at?->format('d/m/Y') }}</time>
                @isset($post->likes_count)<span>{{ $post->likes_count }} Me gusta</span>@endisset
                @if($post->type === \App\Models\Post::QUESTION)
                    @isset($post->answers_count)<span>{{ $post->answers_count }} respuestas</span>@endisset
                    @if($post->accepted_answers_exists ?? false)<span class="resolved">Resuelta</span>@endif
                @endif
                @isset($post->comments_count)<span>{{ $post->comments_count }} comentarios</span>@endisset
                @if($post->closed_at)<span>Cerrada</span>@endif
            </div>
        </li>
    @empty
        <li class="muted">No hay publicaciones para mostrar.</li>
    @endforelse
</ul>
{{ $posts->links() }}
