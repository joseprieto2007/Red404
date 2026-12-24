<x-layout>
    <section class="home-intro">
        <x-logo class="mx-auto w-36 sm:w-52" />
        @auth
            <h1>¡Bienvenido de regreso, {{ auth()->user()->name }}!</h1>
            <p class="muted">Nos alegra verte de nuevo. ¿Qué vas a aprender o compartir hoy?</p>
        @else
            <h1>Bienvenido a Red404</h1>
            <p class="muted">Aprende, comparte y resuelve tus dudas de programación con la comunidad.</p>
        @endauth
    </section>
    <section class="home-feed" aria-labelledby="publicaciones">
        <div class="feed-heading">
            <h2 id="publicaciones">Publicaciones</h2>
            <a class="button primary" href="{{ route('posts.create') }}">Publicar</a>
        </div>
        <form action="{{ route('home') }}" method="get" class="home-search" role="search">
            <div class="home-search-row">
                <label class="sr-only" for="q">Buscar en el foro</label>
                <span class="search-field">
                    <x-ui-icon name="search" />
                    <input type="search" id="q" name="q" maxlength="160" value="{{ $criteria['q'] ?? '' }}" placeholder="Buscar en el foro">
                </span>
                <button class="primary" type="submit">Buscar</button>
            </div>
            <details class="home-filter-options" @if(!empty($criteria['category']) || isset($criteria['tag']) || $filter !== 'recent') open @endif>
                <summary>Filtros</summary>
                <div class="home-filter-fields">
                    <div>
                        <label for="category">Categoría</label>
                        <select id="category" name="category">
                            <option value="">Todas</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->slug }}" @selected(($criteria['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filter">Ver</label>
                        <select id="filter" name="filter">
                            @foreach($filters as $key => $label)
                                <option value="{{ $key }}" @selected($filter === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="primary" type="submit">Aplicar filtros</button>
                    @if(array_filter($criteria))
                        <a href="{{ route('home') }}">Quitar filtros</a>
                    @endif
                </div>
                @if(isset($criteria['tag']))
                    <p class="muted">Etiqueta: {{ $criteria['tag'] }}</p>
                @endif
            </details>
            @isset($criteria['tag'])
                <input type="hidden" name="tag" value="{{ $criteria['tag'] }}">
            @endisset
        </form>
        <x-post-list :posts="$posts" />
    </section>
</x-layout>
