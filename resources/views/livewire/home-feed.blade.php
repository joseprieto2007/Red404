<div>
    <div class="home-feed-layout">
        <aside class="home-category-panel">
            <h2>Categorías</h2>
            <nav class="home-category-badges" aria-label="Categorías del foro">
                @foreach($categories as $categoryOption)
                    <button type="button" @class(['category-badge', 'is-active' => in_array($categoryOption->slug, $selectedCategories, true)])
                        wire:click="toggleCategory('{{ $categoryOption->slug }}')">
                        <span class="category-badge-dot" aria-hidden="true"></span>
                        <span>{{ $categoryOption->name }}</span>
                        <strong>{{ $categoryOption->posts_count }}</strong>
                    </button>
                @endforeach
            </nav>
        </aside>
        <section class="home-feed-content" aria-label="Publicaciones del foro">
            <div class="feed-heading">
                <h2 id="publicaciones">Publicaciones</h2>
                <a class="button primary" href="{{ route('posts.create') }}">Publicar</a>
            </div>
            <div class="home-search" role="search">
                <div class="home-search-row">
                    <label class="sr-only" for="q">Buscar en el foro</label>
                    <span class="search-field">
                        <x-ui-icon name="search" />
                        <input type="search" id="q" maxlength="160" wire:model.live.debounce.250ms="q" placeholder="Buscar en el foro" autocomplete="off">
                    </span>
                    <span class="search-status muted" wire:loading wire:target="q,category,tag,filter" role="status">Actualizando…</span>
                </div>
                <details class="home-filter-options" @if($criteria !== [] || $filter !== 'recent') open @endif wire:ignore.self>
                    <summary>Filtros @if($criteria !== [] || $filter !== 'recent')<span class="filter-dot" aria-hidden="true">•</span>@endif</summary>
                    <div class="home-filter-fields">
                        <div>
                            <label for="category">Categoría</label>
                            <select id="category" wire:model.live="category">
                                <option value="">Todas</option>
                                @foreach($categories as $categoryOption)
                                    <option value="{{ $categoryOption->slug }}">{{ $categoryOption->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="filter">Ver</label>
                            <select id="filter" wire:model.live="filter">
                                @foreach($filters as $key => $label)
                                    <option value="{{ $key }}" @selected($filter === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if($tag !== '')
                            <div class="home-filter-tag">
                                <span class="muted">Etiqueta</span>
                                <strong>{{ $tag }}</strong>
                                <button type="button" class="discussion-action" wire:click="$set('tag', '')">Quitar</button>
                            </div>
                        @endif
                        @if($criteria !== [] || $filter !== 'recent')
                            <button type="button" class="home-filter-clear" wire:click="clearFilters">Quitar filtros</button>
                        @endif
                    </div>
                </details>
            </div>
            <x-post-list :posts="$posts" />
        </section>
    </div>
</div>
