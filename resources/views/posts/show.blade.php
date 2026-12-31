@php
    $categoryIcons = [
        'desarrollo-web' => 'code',
        'desarrollo-movil' => 'devices',
        'desarrollo-de-escritorio' => 'monitor',
        'bases-de-datos' => 'database',
        'algoritmos' => 'braces',
        'sistemas-operativos' => 'cpu',
        'infraestructura-y-devops' => 'server',
        'seguridad' => 'shield',
        'otra' => 'tag',
        'herramientas-de-desarrollo' => 'wrench',
        'programacion-general' => 'code',
    ];
    $categoryHue = ['programacion-general' => 215][$post->category->slug] ?? abs(crc32($post->category->slug)) % 360;
@endphp
<x-layout :title="$post->title">
    <div class="post-page">
        <article class="reading post-detail">
            <nav class="post-breadcrumb" aria-label="Ruta de navegación">
                <a href="{{ route('home') }}">Foro</a> / <a href="{{ route('home', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a>
            </nav>
            <header class="post-heading">
                <div class="post-kicker">
                    <span @class(['post-type', 'post-type-question' => $post->type === \App\Models\Post::QUESTION, 'post-type-contribution' => $post->type === \App\Models\Post::CONTRIBUTION])>
                        <span class="post-badge-icon"><x-ui-icon :name="$post->type === \App\Models\Post::QUESTION ? 'comment' : 'light'" /></span>
                        <span>{{ \App\Models\Post::TYPE_LABELS[$post->type] }}</span>
                    </span>
                    <a class="post-category-badge" style="--category-hue: {{ $categoryHue }};"
                        href="{{ route('home', ['category' => $post->category->slug]) }}">
                        <span class="post-badge-icon"><x-ui-icon name="{{ $categoryIcons[$post->category->slug] ?? 'tag' }}" /></span>
                        <span>{{ $post->category->name }}</span>
                    </a>
                    @if(($post->answers_count ?? 0) > 0)<span class="resolved icon-label"><x-ui-icon name="check" /> Resuelta</span>@endif
                    @if($post->closed_at)<span>Cerrada</span>@endif
                </div>
                <h1>{{ $post->title }}</h1>
                <div class="post-meta">
                    <x-author :user="$post->author" />
                    <time datetime="{{ $post->created_at?->toAtomString() }}">{{ $post->created_at?->format('d/m/Y H:i') }} UTC</time>
                    @if($post->edited_at)<span>Editada el {{ $post->edited_at->format('d/m/Y') }}</span>@endif
                    @can('toggleParticipation', $post)
                        <form class="post-meta-participation" method="post" action="{{ route('posts.participation', $post) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="participation" value="{{ $post->closed_at ? 'open' : 'closed' }}">
                            <button type="submit" class="post-meta-toggle" aria-label="{{ $post->closed_at ? 'Abrir participación' : 'Cerrar participación' }}">
                                <x-ui-icon name="{{ $post->closed_at ? 'unlock' : 'lock' }}" /> {{ $post->closed_at ? 'Abrir participación' : 'Cerrar participación' }}
                            </button>
                        </form>
                    @endcan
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
        <livewire:comments-section :post-id="$post->id" />
    </div>
</x-layout>
