<x-layout :title="$post->title">
    <div class="post-page">
        <article class="reading post-detail">
            <nav class="post-breadcrumb" aria-label="Ruta de navegación">
                <a href="{{ route('home') }}">Foro</a> / <a href="{{ route('home', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a>
            </nav>
            <header class="post-heading">
                <div class="post-kicker">
                    <span class="post-type">{{ \App\Models\Post::TYPE_LABELS[$post->type] }}</span>
                    <a href="{{ route('home', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a>
                    @if($post->acceptedAnswers->isNotEmpty())<span class="resolved icon-label"><x-ui-icon name="check" /> Resuelta</span>@endif
                    @if($post->closed_at)<span>Cerrada</span>@endif
                </div>
                <h1>{{ $post->title }}</h1>
                <div class="post-meta">
                    <x-author :user="$post->author" />
                    <time datetime="{{ $post->created_at?->toAtomString() }}">{{ $post->created_at?->format('d/m/Y H:i') }} UTC</time>
                    @if($post->edited_at)<span>Editada el {{ $post->edited_at->format('d/m/Y') }}</span>@endif
                </div>
            </header>
            <div class="rich-text post-body">{{ $rendered }}</div>
            <footer class="post-footer">
                @if($post->tags->isNotEmpty())
                    <ul class="post-tags" aria-label="Etiquetas">
                        @foreach($post->tags as $tag)
                            <li><a class="tag" href="{{ route('home', ['tag' => $tag->key]) }}">{{ $tag->name }}</a></li>
                        @endforeach
                    </ul>
                @endif
                <div class="discussion-actions" aria-label="Acciones de la publicación" role="group">
                    <x-like-button :route="route('posts.like', $post)" :liked="$liked" :count="$post->likes_count" :owner-id="$post->author_id" />
                    @if(auth()->user()?->mayParticipate('bookmark'))
                        <form action="{{ route('posts.bookmark', $post) }}" method="post">
                            @csrf @method($saved ? 'DELETE' : 'PUT')
                            <button class="discussion-action icon-label" type="submit" aria-pressed="{{ $saved ? 'true' : 'false' }}">
                                <x-ui-icon name="bookmark" /> {{ $saved ? 'Quitar de guardados' : 'Guardar' }}
                            </button>
                        </form>
                    @endif
                    @can('update', $post)
                        <a class="discussion-action icon-label" href="{{ route('posts.edit', $post) }}"><x-ui-icon name="edit" /> Editar publicación</a>
                        @can('delete', $post)
                            <form action="{{ route('posts.destroy', $post) }}" method="post" data-confirm="¿Retirar esta publicación?">
                                @csrf @method('DELETE')
                                <button class="discussion-action icon-label danger" type="submit"><x-ui-icon name="trash" /> Retirar</button>
                            </form>
                        @endcan
                    @endcan
                    <button class="discussion-action icon-label" type="button" data-copy-link="{{ route('posts.show', $post) }}">
                        <x-ui-icon name="link" /> <span data-copy-label>Copiar enlace</span>
                    </button>
                    <x-report :target="$post->id" kind="post" />
                </div>
            </footer>
        </article>
        @if($post->type === \App\Models\Post::QUESTION)
            <section class="reading discussion-section" aria-labelledby="respuestas">
                <div class="responses-heading">
                    <h2 id="respuestas">{{ $focus ? 'Respuesta a la pregunta' : 'Respuestas' }}</h2>
                    @unless($focus)
                        <span class="muted">{{ $answers->total() }} {{ $answers->total() === 1 ? 'respuesta' : 'respuestas' }}</span>
                    @endunless
                </div>
                @if($focus)
                    <p><a href="{{ route('posts.show', $post) }}#respuestas">Ver todas las respuestas</a></p>
                @else
                    @can('answer', $post)
                        <details class="discussion-compose" @if(old('document') !== null || $errors->has('document')) open @endif>
                            <summary class="discussion-action icon-label"><x-ui-icon name="reply" /> Responder</summary>
                            <form action="{{ route('answers.store', $post) }}" method="post" class="form-stack">
                                @csrf
                                <x-editor />
                                <button type="submit" class="primary icon-label"><x-ui-icon name="send" /> Publicar respuesta</button>
                            </form>
                        </details>
                    @endcan
                @endif
                @forelse($answers as $answer)
                    <x-answer :post="$post" :answer="$answer" :accepted="$accepted === $answer->id" :focused="$focus !== null" />
                @empty
                    <p class="muted">Todavía no hay respuestas.</p>
                @endforelse
                @if(!$focus)
                    {{ $answers->links() }}
                @endif
            </section>
        @endif
        @if($focus)
            <x-comments :post="$post" :comments="$comments" :answer="$focus" />
        @elseif($post->type === \App\Models\Post::CONTRIBUTION)
            <x-comments :post="$post" :comments="$comments" />
        @endif
    </div>
</x-layout>
