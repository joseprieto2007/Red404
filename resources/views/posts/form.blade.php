@php($title = $post->exists ? 'Editar publicación' : 'Nueva publicación')
@php($checkedTags = (array) old('tags', session()->hasOldInput('title') ? [] : $selectedTags))
<x-layout :title="$title">
    <div class="composer">
        <header class="composer-header">
            <a class="icon-label" href="{{ $post->exists ? route('posts.show', $post) : route('home') }}">
                <x-ui-icon name="back" /> {{ $post->exists ? 'Volver a la publicación' : 'Volver al inicio' }}
            </a>
            <h1>{{ $title }}</h1>
            @unless($post->exists)
                <p class="muted">Haz una pregunta concreta o comparte un aporte con la comunidad.</p>
            @endunless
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
                    <p class="muted">Incluye contexto y, si ayuda, añade un fragmento de código o una imagen.</p>
                    <x-editor :document="$post->document ?? null" :post-id="$post->id ?? null" />
                </section>
                <aside class="composer-tags" aria-labelledby="composer-tags">
                    <h2 id="composer-tags">Etiquetas</h2>
                    <label for="tag_names">Añadir etiquetas</label>
                    <input type="text" id="tag_names" name="tag_names" maxlength="420" value="{{ old('tag_names') }}"
                        placeholder="Ej.: Laravel, API" aria-describedby="tag-names-help">
                    <p class="muted" id="tag-names-help">Separa los nombres con comas. Si ya existen, se reutilizan.</p>
                    <fieldset>
                        <legend class="muted">O elige del catálogo. Máximo 5 en total.</legend>
                        <div class="tag-options">
                            @foreach($tags as $tag)
                                <label><input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $checkedTags))> {{ $tag->name }}</label>
                            @endforeach
                        </div>
                    </fieldset>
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
