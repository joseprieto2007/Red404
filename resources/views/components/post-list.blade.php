@props(['posts', 'showPins' => false])
@php($canPinPosts = $showPins && auth()->user()?->isAdministrator())
<ul {{ $attributes->class('post-list publication-list') }}>
    @forelse($posts as $post)
        @php($isResolved = ($post->answers_count ?? 0) > 0)
        @php($isDraft = $post->published_at === null)
        @php($authorRole = $post->author?->roleModel())
        <li style="--post-role-color: {{ $authorRole?->postColor() ?? 'transparent' }}; --post-author-color: {{ $authorRole?->post_color ?: 'var(--muted)' }}" @class([
            'post-row',
            'post-row-moderator' => $post->author?->role === \App\Models\User::ROLE_MODERATOR,
            'post-row-administrator' => $post->author?->role === \App\Models\User::ROLE_ADMINISTRATOR,
        ])>
            <div class="post-stats" aria-label="Actividad de la publicación">
                <div @class(['post-stat', 'is-resolved' => ($post->answers_count ?? 0) > 0])>
                    <x-ui-icon class="post-stat-icon" name="check" />
                    <strong>{{ $post->answers_count ?? 0 }}</strong>
                    <span>{{ ($post->answers_count ?? 0) === 1 ? 'solución' : 'soluciones' }}</span>
                </div>
                <div class="post-stat">
                    <x-ui-icon class="post-stat-icon" name="heart" />
                    <strong>{{ $post->likes_count ?? 0 }}</strong>
                    <span>Me gusta</span>
                </div>
            </div>
            <div class="post-row-content">
                <div class="post-row-kicker">
                    <span>{{ $isDraft ? 'Borrador' : \App\Models\Post::TYPE_LABELS[$post->type] }}</span>
                    @if($post->category)<a href="{{ route('home', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a>@endif
                    @if($isResolved)<span class="resolved icon-label"><x-ui-icon name="check" /> Resuelta</span>@endif
                    @if($post->closed_at)<span>Cerrada</span>@endif
                </div>
                <h3><a href="{{ $isDraft ? route('posts.edit', $post) : route('posts.show', $post) }}">{{ $post->title }}</a></h3>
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
                        @if($canPinPosts && ! $isDraft)
                            @if($post->pinned_until?->isFuture())
                                <span class="post-pin-status icon-label" title="Fijada hasta {{ $post->pinned_until->format('d/m/Y H:i') }}">
                                    <x-ui-icon name="pin" /> Fijada
                                </span>
                            @endif
                            <x-post-pin-dialog :post="$post" />
                        @endif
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
