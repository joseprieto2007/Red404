@props(['posts', 'showPins' => false])
@php($canPinPosts = $showPins && auth()->user()?->isAdministrator())
<ul {{ $attributes->class('post-list publication-list') }}>
    @forelse($posts as $post)
        @php($isResolved = ($post->answers_count ?? 0) > 0)
        @php($isDraft = $post->published_at === null)
        <li @class([
            'post-row',
            'post-row-moderator' => $post->author?->role === \App\Models\User::ROLE_MODERATOR,
            'post-row-administrator' => $post->author?->role === \App\Models\User::ROLE_ADMINISTRATOR,
        ])>
            <div class="post-stats" aria-label="Actividad de la publicación">
                <div @class(['post-stat', 'is-resolved' => ($post->answers_count ?? 0) > 0])>
                    <strong>{{ $post->answers_count ?? 0 }}</strong>
                    <span>{{ ($post->answers_count ?? 0) === 1 ? 'solución' : 'soluciones' }}</span>
                </div>
                <div class="post-stat">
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
                            <button type="button" class="post-pin-button icon-label" data-pin-open="#pin-dialog-{{ $post->id }}"
                                aria-label="{{ $post->pinned_until?->isFuture() ? 'Cambiar duración del pin' : 'Fijar publicación' }}">
                                <x-ui-icon name="pin" />
                            </button>
                            <dialog id="pin-dialog-{{ $post->id }}" class="post-pin-dialog">
                                <form method="post" action="{{ route('admin.posts.pin', $post) }}">
                                    @csrf
                                    @method('PATCH')
                                    <h2>{{ $post->pinned_until?->isFuture() ? 'Editar fijado' : 'Fijar publicación' }}</h2>
                                    <p>¿Por cuánto tiempo quieres fijar este mensaje?</p>
                                    <div class="post-pin-options">
                                        @foreach(['24' => '24 horas', '72' => '3 días', '168' => '7 días', '720' => '30 días'] as $hours => $label)
                                            <label>
                                                <input type="radio" name="duration" value="{{ $hours }}" @checked($hours === '168')>
                                                {{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="post-pin-actions">
                                        <button type="button" class="button" data-pin-close>Cancelar</button>
                                        <button type="submit" class="button primary">{{ $post->pinned_until?->isFuture() ? 'Editar periodo' : 'Fijar mensaje' }}</button>
                                    </div>
                                </form>
                                @if($post->pinned_until?->isFuture())
                                    <form method="post" action="{{ route('admin.posts.unpin', $post) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="post-pin-unpin">Quitar fijado</button>
                                    </form>
                                @endif
                            </dialog>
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
