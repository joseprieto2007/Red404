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
                <livewire:post-actions :post-id="$post->id" />
            </footer>
        </article>
        @if($post->type === \App\Models\Post::QUESTION || $focus)
            <livewire:answers-section :post-id="$post->id" :focus-id="$focus?->id" />
        @endif
        @if(! $focus && $post->type === \App\Models\Post::CONTRIBUTION)
            <livewire:comments-section :post-id="$post->id" />
        @endif
    </div>
</x-layout>
