@php
    $title = $post->exists ? 'Editar publicación' : 'Nueva publicación';
    $selectedTagNames = old('tag_names', $post->exists ? $post->tags->pluck('name')->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all() : []);
    $initialTags = is_array($selectedTagNames) ? array_values(array_filter($selectedTagNames, fn ($tag) => is_string($tag) && trim($tag) !== '')) : [];
@endphp
<x-layout :title="$title">
    <div class="composer">
        <header class="composer-header">
            <a class="icon-label" href="{{ $post->exists ? route('posts.show', $post) : route('home') }}">
                <x-ui-icon name="back" /> {{ $post->exists ? 'Volver a la publicación' : 'Volver al inicio' }}
            </a>
            <h1>{{ $title }}</h1>
        </header>
        <form action="{{ $post->exists ? route('posts.update', $post) : route('posts.store') }}" method="post" class="composer-form">
            @csrf
            @if($post->exists)
                @method('PATCH')
            @endif
            <div class="composer-details">
                <div>
                    <label for="title">Título</label>
                    <input id="title" name="title" minlength="15" maxlength="150" value="{{ old('title', $post->title) }}" placeholder="Resume tu pregunta o aporte" required>
                </div>
                <div>
                    @if($post->exists)
                        <span class="composer-label">Tipo de publicación</span>
                        <p class="tag">{{ \App\Models\Post::TYPE_LABELS[$post->type] }}</p>
                    @else
                        <label for="type">Tipo de publicación</label>
                        <select id="type" name="type">
                            @foreach(\App\Models\Post::TYPE_LABELS as $key => $label)
                                <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div>
                    <label for="category_name">Categoría</label>
                    <input id="category_name" name="category_name" list="post-categories" maxlength="100"
                        value="{{ old('category_name', $post->category?->name) }}"
                        placeholder="Busca o escribe una nueva" autocomplete="off" required>
                    <datalist id="post-categories">
                        @foreach($categories as $category)
                            <option value="{{ $category->name }}"></option>
                        @endforeach
                    </datalist>
                </div>
            </div>
            <div class="composer-workspace">
                <section class="min-w-0" aria-labelledby="composer-content">
                    <h2 id="composer-content">Contenido</h2>
                    <x-editor :document="$post->document ?? null" :post-id="$post->id ?? null" />
                </section>
                <aside class="composer-tags" aria-labelledby="composer-tags">
                    <h2 id="composer-tags">Etiquetas</h2>
                    <div class="tag-input" data-tag-input data-max="5">
                        <ul class="tag-chips" data-tag-chips aria-label="Etiquetas de la publicación">
                            @foreach($initialTags as $tagName)
                                <li class="tag-chip" data-tag-chip data-tag-name="{{ $tagName }}">
                                    <span>{{ $tagName }}</span>
                                    <button type="button" data-tag-remove aria-label="Quitar {{ $tagName }}">
                                        <x-ui-icon name="close" />
                                    </button>
                                    <input type="hidden" name="tag_names[]" value="{{ $tagName }}">
                                </li>
                            @endforeach
                        </ul>
                        <label class="sr-only" for="tag_names">Añadir etiqueta</label>
                        <input type="text" id="tag_names" class="tag-entry" data-tag-entry maxlength="80"
                            placeholder="Escribe una etiqueta y pulsa Enter" autocomplete="off"
                            aria-describedby="tag-names-help">
                    </div>
                    <p class="muted" id="tag-names-help">Hasta cinco etiquetas. Pulsa Enter para añadir cada una.</p>
                    <p class="tag-feedback field-error" data-tag-feedback role="status" aria-live="polite"></p>
                </aside>
            </div>
            <div class="composer-actions">
                <a href="{{ $post->exists ? route('posts.show', $post) : route('home') }}">Cancelar</a>
                <button class="primary icon-label" type="submit">
                    <x-ui-icon :name="$post->exists ? 'check' : 'send'" />
                    {{ $post->exists ? 'Guardar cambios' : 'Publicar' }}
                </button>
            </div>
        </form>
    </div>
</x-layout>
