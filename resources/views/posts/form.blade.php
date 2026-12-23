@php($title = $post->exists ? 'Editar publicación' : 'Nueva publicación')
<x-layout :title="$title">
    <div class="reading">
        <p><a href="{{ $post->exists ? route('posts.show', $post) : route('home') }}">Volver</a></p>
        <h1>{{ $title }}</h1>
        <form action="{{ $post->exists ? route('posts.update', $post) : route('posts.store') }}" method="post" class="form-stack">
            @csrf
            @if($post->exists)
                @method('PATCH')
                <p class="muted">{{ \App\Models\Post::TYPE_LABELS[$post->type] }}</p>
            @else
                <div>
                    <label for="type">Tipo de publicación</label>
                    <select id="type" name="type">
                        @foreach(\App\Models\Post::TYPE_LABELS as $key => $label)
                            <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="title">Título</label>
                <input id="title" name="title" minlength="15" maxlength="150" value="{{ old('title', $post->title) }}" required>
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
            <fieldset>
                <legend>Etiquetas (selecciona de 1 a 5)</legend>
                <div class="tag-options">
                    @foreach($tags as $tag)
                        <label><input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, (array) old('tags', $selectedTags)))> {{ $tag->name }}</label>
                    @endforeach
                </div>
            </fieldset>
            <x-editor :document="$post->document ?? null" :post-id="$post->id ?? null" />
            <button class="primary" type="submit">{{ $post->exists ? 'Guardar cambios' : 'Publicar' }}</button>
        </form>
    </div>
</x-layout>
