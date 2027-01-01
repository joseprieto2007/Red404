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
    $categoryHues = ['programacion-general' => 215];
    $filterIcons = [
        'all' => 'table',
        'recent' => 'calendar',
        'liked' => 'heart',
        'unresolved' => 'alert',
        'unanswered' => 'comment',
        'resolved' => 'check',
        'contributions' => 'light',
    ];
@endphp
<div>
    <div class="home-feed-layout">
        <div class="home-filters-drawer">
            <input class="home-filters-toggle" type="checkbox" id="home-filters-toggle" aria-label="Mostrar u ocultar categorías y filtros">
            <label class="home-filters-summary" for="home-filters-toggle">
                <span>Categorías y filtros</span>
                <span class="home-filters-chevron" aria-hidden="true"></span>
            </label>
            <div class="home-filters-body">
                    <aside class="home-category-panel">
                        <section class="home-filter-panel" aria-labelledby="post-types-heading">
                            <h2 id="post-types-heading">Tipo de publicación</h2>
                            <nav class="home-category-badges home-type-badges" aria-label="Tipo de publicación">
                                @foreach([\App\Models\Post::QUESTION => 'Preguntas', \App\Models\Post::CONTRIBUTION => 'Aportes'] as $typeKey => $typeLabel)
                                    <button type="button" wire:key="type-{{ $typeKey }}" @class([
                                        'category-badge',
                                        'type-badge-question' => $typeKey === \App\Models\Post::QUESTION,
                                        'type-badge-contribution' => $typeKey === \App\Models\Post::CONTRIBUTION,
                                        'is-active' => in_array($typeKey, $selectedTypes, true),
                                    ]) wire:click="toggleType('{{ $typeKey }}')">
                                        <span class="category-badge-dot" aria-hidden="true"><x-ui-icon name="{{ $typeKey === \App\Models\Post::QUESTION ? 'comment' : 'light' }}" /></span>
                                        <span>{{ $typeLabel }}</span>
                                        <strong>{{ $typeCounts[$typeKey] ?? 0 }}</strong>
                                    </button>
                                @endforeach
                            </nav>
                        </section>
                        <section class="home-filter-panel" aria-labelledby="categories-heading">
                            <h2 id="categories-heading">Categorías</h2>
                            <nav class="home-category-badges" aria-label="Categorías del foro">
                                @foreach($categories as $categoryOption)
                                    <button type="button" wire:key="category-{{ $categoryOption->id }}" @class(['category-badge', 'is-active' => in_array($categoryOption->slug, $selectedCategories, true)])
                                        style="--category-hue: {{ $categoryHues[$categoryOption->slug] ?? (($loop->index * 37) % 360) }};"
                                        wire:click="toggleCategory('{{ $categoryOption->slug }}')">
                                        <span class="category-badge-dot" aria-hidden="true"><x-ui-icon name="{{ $categoryIcons[$categoryOption->slug] ?? 'tag' }}" /></span>
                                        <span>{{ $categoryOption->name }}</span>
                                        <strong>{{ $categoryOption->posts_count }}</strong>
                                    </button>
                                @endforeach
                            </nav>
                        </section>
                    </aside>
                    <aside class="home-sort-panel" aria-labelledby="home-sort-heading">
                        <h2 id="home-sort-heading">Explorar publicaciones</h2>
                        <nav class="home-sort-options" aria-label="Explorar publicaciones">
                            @foreach($filters as $filterKey => $filterLabel)
                                <button type="button" wire:key="filter-{{ $filterKey }}" @class(['home-sort-option', 'is-active' => $filter === $filterKey])
                                    wire:click="$set('filter', '{{ $filterKey }}')">
                                    <x-ui-icon name="{{ $filterIcons[$filterKey] ?? 'tag' }}" />
                                    <span>{{ $filterLabel }}</span>
                                </button>
                            @endforeach
                        </nav>
                    </aside>
            </div>
        </div>
        <section class="home-feed-content" aria-label="Publicaciones del foro">
            <div class="feed-heading">
                <h2 id="publicaciones">Publicaciones</h2>
                @if(auth()->user()?->hasVerifiedEmail() === false)
                    <a class="button primary" href="{{ route('posts.create') }}" data-verification-required
                        data-verification-url="{{ route('verification.notice') }}" data-email-url="{{ route('account.edit', ['section' => 'correo']) }}">Publicar</a>
                @else
                    <a class="button primary" href="{{ route('posts.create') }}">Publicar</a>
                @endif
            </div>
            <div id="home-search" class="home-search" role="search">
                <div class="home-search-row">
                    <label class="sr-only" for="q">Buscar en el foro</label>
                    <span class="search-field">
                        <x-ui-icon name="search" />
                        <input type="search" id="q" maxlength="160" wire:model.live.debounce.250ms="q" placeholder="Buscar en el foro" autocomplete="off">
                    </span>
                    <span class="search-status muted" wire:loading role="status">Actualizando…</span>
                </div>
                @if($criteria !== [] || $filter !== 'all')
                    <div class="home-filter-clear">
                        <button type="button" class="button filter-clear-button" wire:click="clearFilters">
                            Limpiar filtros
                        </button>
                    </div>
                @endif
            </div>
            <div class="home-post-list-state">
                <div class="post-list-skeleton" wire:loading.flex aria-hidden="true">
                    @for($skeletonIndex = 0; $skeletonIndex < 3; $skeletonIndex++)
                        <article class="post-row skeleton-post-row">
                            <div class="skeleton-post-stats">
                                <span class="skeleton-block skeleton-stat"></span>
                                <span class="skeleton-block skeleton-stat"></span>
                            </div>
                            <div class="skeleton-post-content">
                                <div class="skeleton-post-kicker">
                                    <span class="skeleton-block skeleton-kicker"></span>
                                    <span class="skeleton-block skeleton-kicker-category"></span>
                                </div>
                                <span class="skeleton-block skeleton-title"></span>
                                <span class="skeleton-block skeleton-line"></span>
                                <span class="skeleton-block skeleton-line skeleton-line-short"></span>
                                <div class="skeleton-post-footer">
                                    <span class="skeleton-block skeleton-pill"></span>
                                    <span class="skeleton-block skeleton-pill-small"></span>
                                </div>
                            </div>
                        </article>
                    @endfor
                </div>
                <div class="home-post-content" wire:loading.remove>
                     <x-post-list :posts="$posts" :show-pins="$filter === 'all'" />
                </div>
            </div>
        </section>
    </div>
</div>
