@props(['posts'])
<ul {{ $attributes->class('post-list publication-list') }}>
    @forelse($posts as $post)
        @php($isResolved = $post->accepted_answers_exists ?? false)
        <li class="post-row">
            <div class="post-stats" aria-label="Actividad de la publicación">
                <div @class(['post-stat', 'is-resolved' => $isResolved])>
                    <strong>{{ $post->answers_count ?? 0 }}</strong>
                    <span>{{ ($post->answers_count ?? 0) === 1 ? 'respuesta' : 'respuestas' }}</span>
                </div>
                @php($canLike = auth()->user()?->mayParticipate('like') && auth()->id() !== $post->author_id)
                <livewire:post-like :post-id="$post->id" :count="$post->likes_count ?? 0"
                    :liked="(bool) ($post->liked ?? false)" :can-like="$canLike"
                    wire:key="post-like-{{ $post->id }}" />
                @if($post->type === \App\Models\Post::CONTRIBUTION)
                    <div class="post-stat">
                        <strong>{{ $post->comments_count ?? 0 }}</strong>
                        <span>{{ ($post->comments_count ?? 0) === 1 ? 'comentario' : 'comentarios' }}</span>
                    </div>
                @endif
            </div>
            <div class="post-row-content">
                <div class="post-row-kicker">
                    <span>{{ \App\Models\Post::TYPE_LABELS[$post->type] }}</span>
                    <a href="{{ route('home', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a>
                    @if($isResolved)<span class="resolved icon-label"><x-ui-icon name="check" /> Resuelta</span>@endif
                    @if($post->closed_at)<span>Cerrada</span>@endif
                </div>
                <h3><a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a></h3>
                @php($excerpt = \Illuminate\Support\Str::squish((string) ($post->body_text ?? '')))
                @if($excerpt !== '')
                    <p class="post-excerpt">{{ \Illuminate\Support\Str::limit($excerpt, 210) }}</p>
                @endif
                <div class="post-row-footer">
                    @if($post->tags->isNotEmpty())
                        <ul class="post-row-tags" aria-label="Etiquetas">
                            @foreach($post->tags as $tag)
                                <li><a href="{{ route('home', ['tag' => $tag->key]) }}">{{ $tag->name }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="post-row-meta">
                        <x-author :user="$post->author" />
                        <time datetime="{{ $post->created_at?->toAtomString() }}">{{ $post->created_at?->format('d/m/Y') }}</time>
                    </div>
                </div>
            </div>
        </li>
    @empty
        <li class="muted">No hay publicaciones para mostrar.</li>
    @endforelse
</ul>
{{ $posts->links() }}
