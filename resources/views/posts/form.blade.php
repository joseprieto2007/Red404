@php
    $title = $post->exists ? 'Editar publicación' : 'Nueva publicación';
    $selectedTagNames = old('tag_names', $post->exists ? $post->tags->pluck('name')->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all() : []);
    $initialTags = is_array($selectedTagNames) ? array_values(array_filter($selectedTagNames, fn ($tag) => is_string($tag) && trim($tag) !== '')) : [];
    $customCategoryId = $categories->firstWhere('name', 'Otra')?->id;
    $hasCustomCategory = old('category_name') !== null || (string) old('category_id', $post->category_id) === (string) $customCategoryId;
@endphp
<x-layout :title="$title">
    <div class="composer">
        <header class="composer-header">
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
                    <label for="category_id">Categoría</label>
                    <select id="category_id" name="category_id" data-category-select data-custom-category-id="{{ $customCategoryId }}" required>
                        <option value="">Selecciona una categoría</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" data-category-slug="{{ $category->slug }}" @selected((string) old('category_id', $post->category_id) === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <div class="custom-category-field" data-custom-category-field @if(! $hasCustomCategory) hidden @endif>
                        <label for="category_name">Nombre de la categoría</label>
                        <input id="category_name" name="category_name" value="{{ old('category_name') }}" maxlength="100"
                            placeholder="Ej.: Inteligencia artificial" @required($hasCustomCategory)>
                        <p class="muted">Se añadirá al catálogo cuando la comunidad la use con frecuencia.</p>
                    </div>
                </div>
                <div>
                    <label for="participation">Participación</label>
                    <select id="participation" name="participation">
                        <option value="open" @selected(old('participation', $post->closed_at ? 'closed' : 'open') === 'open')>Abierta: permite nuevas respuestas y comentarios</option>
                        <option value="closed" @selected(old('participation', $post->closed_at ? 'closed' : 'open') === 'closed')>Cerrada: solo lectura</option>
                    </select>
                </div>
            </div>
            <div class="composer-workspace">
                <section class="min-w-0" aria-labelledby="composer-content">
                    <h2 id="composer-content">Contenido</h2>
                    <x-editor :document="$post->document ?? null" :post-id="$post->id ?? null" />
                </section>
            </div>
            <div class="composer-footer">
                <div class="composer-tags" data-tag-input data-max="5">
                    <div class="composer-tags-row">
                        <label for="tag_names">Etiquetas</label>
                        <div class="tag-entry-field">
                            <input type="text" id="tag_names" class="tag-entry" data-tag-entry maxlength="80"
                                placeholder="Escribe una etiqueta y pulsa Enter" autocomplete="off"
                                aria-describedby="tag-names-help">
                        </div>
                        <span class="muted tag-names-help" id="tag-names-help"><span data-tag-count>{{ count($initialTags) }}</span>/5</span>
                    </div>
                    <div class="composer-tags-chips">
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
                    </div>
                    <p class="tag-feedback field-error" data-tag-feedback role="status" aria-live="polite"></p>
                </div>
                <div class="composer-actions">
                    <a href="{{ $post->exists && $post->isVisible() ? route('posts.show', $post) : route('users.show', ['user' => auth()->user()->username, 'tab' => 'posts']) }}">Cancelar</a>
                    <button type="submit" name="status" value="draft">Guardar borrador</button>
                    <button class="primary icon-label" type="submit" name="status" value="published">
                        <x-ui-icon name="send" /> {{ $post->exists ? 'Guardar y publicar' : 'Publicar' }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-layout>
