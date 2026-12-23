<x-layout :title="$post->title">
    <article class="reading">
        <nav class="muted" aria-label="Ruta de navegación">
            <a href="{{ route('home') }}">Foro</a> / <a href="{{ route('home', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a>
        </nav>
        <h1 class="mt-2">{{ $post->title }}</h1>
        <div class="post-meta">
            <span>{{ \App\Models\Post::TYPE_LABELS[$post->type] }}</span>
            <x-author :user="$post->author" />
            <time datetime="{{ $post->created_at?->toAtomString() }}">{{ $post->created_at?->format('d/m/Y H:i') }} UTC</time>
            @if($post->edited_at)<span>Editada el {{ $post->edited_at->format('d/m/Y') }}</span>@endif
            @if($post->acceptedAnswers->isNotEmpty())<span class="resolved">Resuelta</span>@endif
            @if($post->closed_at)<span>Cerrada</span>@endif
            @foreach($post->tags as $tag)
                <a class="tag" href="{{ route('home', ['tag' => $tag->key]) }}">{{ $tag->name }}</a>
            @endforeach
        </div>
        <div class="rich-text section-rule">{{ $rendered }}</div>
        <div class="flex flex-wrap gap-2 section-rule">
            <button type="button" data-copy-link="{{ route('posts.show', $post) }}">Copiar enlace</button>
            <x-report :target="$post->id" kind="post" />
            <x-like-button :route="route('posts.like', $post)" :liked="$liked" :count="$post->likes_count" :owner-id="$post->author_id" />
            @if(auth()->user()?->mayParticipate('bookmark'))
                <form action="{{ route('posts.bookmark', $post) }}" method="post">
                    @csrf @method($saved ? 'DELETE' : 'PUT')
                    <button type="submit" aria-pressed="{{ $saved ? 'true' : 'false' }}">{{ $saved ? 'Quitar de guardados' : 'Guardar' }}</button>
                </form>
            @endif
            @can('update', $post)
                <a class="button" href="{{ route('posts.edit', $post) }}">Editar publicación</a>
                @can('delete', $post)
                    <form action="{{ route('posts.destroy', $post) }}" method="post" data-confirm="¿Retirar esta publicación?">
                        @csrf @method('DELETE')
                        <button class="danger" type="submit">Retirar</button>
                    </form>
                @endcan
            @endcan
        </div>
    </article>
    @if(!$focus)
        <x-comments :post="$post" :comments="$comments" />
    @endif
    @if($post->type === \App\Models\Post::QUESTION)
        <section class="reading section-rule" aria-labelledby="respuestas">
            <h2 id="respuestas">{{ $focus ? 'Respuesta a la pregunta' : 'Respuestas' }}</h2>
            @if($focus)
                <p><a href="{{ route('posts.show', $post) }}#respuestas">Ver todas las respuestas</a></p>
            @endif
            @forelse($answers as $answer)
                <x-answer :post="$post" :answer="$answer" :accepted="$accepted === $answer->id" :focused="$focus !== null" />
            @empty
                <p class="muted">Todavía no hay respuestas.</p>
            @endforelse
            @if(!$focus)
                {{ $answers->links() }}
                @can('answer', $post)
                    <section class="section-rule">
                        <h3>Escribe una respuesta</h3>
                        <form action="{{ route('answers.store', $post) }}" method="post" class="form-stack">
                            @csrf
                            <x-editor />
                            <button type="submit" class="primary">Publicar respuesta</button>
                        </form>
                    </section>
                @endcan
            @else
                <x-comments :post="$post" :comments="$comments" :answer="$focus" />
            @endif
        </section>
    @endif
</x-layout>
