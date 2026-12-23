<x-layout>
    <section class="home-intro">
        <x-logo class="mx-auto w-52 sm:w-72" />
        <h1>Foro de programación</h1>
        <p class="muted">Haz preguntas y comparte lo que aprendes programando.</p>
    </section>
    <section aria-labelledby="publicaciones">
        <div class="flex flex-wrap items-baseline justify-between gap-3">
            <h2 id="publicaciones">Publicaciones</h2>
            <a class="button primary" href="{{ route('posts.create') }}">Publicar</a>
        </div>
        <form action="{{ route('home') }}" method="get" class="filters" role="search">
            <div class="filter-search">
                <label for="q">Buscar en el foro</label>
                <input type="search" id="q" name="q" maxlength="160" value="{{ $criteria['q'] ?? '' }}">
            </div>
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
            @if(isset($criteria['tag']))
                <input type="hidden" name="tag" value="{{ $criteria['tag'] }}">
            @endif
            <button type="submit">Buscar</button>
        </form>
        @if(array_filter($criteria))
            <p class="muted">
                @if(isset($criteria['tag'])) Etiqueta: {{ $criteria['tag'] }} · @endif
                <a href="{{ route('home') }}">Quitar filtros</a>
            </p>
        @endif
        <x-post-list :posts="$posts" />
    </section>
</x-layout>
