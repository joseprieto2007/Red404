@php($title = $post->exists ? 'Editar publicación' : 'Nueva publicación')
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
                    <label for="category_id">Categoría</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Selecciona una categoría</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $post->category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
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
                    <fieldset>
                        <legend class="muted">Selecciona de 1 a 5.</legend>
                        <div class="tag-options">
                            @foreach($tags as $tag)
                                <label><input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, (array) old('tags', $selectedTags)))> {{ $tag->name }}</label>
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
