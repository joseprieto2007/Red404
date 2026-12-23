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
</x-layout>
