<x-admin-layout :title="$kindLabel.' #'.$item->id">
    <div class="reading">
        <section aria-labelledby="content-title">
            <h2 id="content-title">{{ $post->title }}</h2>
            <div class="post-meta">
                <x-author :user="$item->author" />
                <span>{{ $item->trashed() ? 'Retirado' : ($item->hidden_at ? 'Oculto' : 'Publicado') }}</span>
                @if($post->closed_at)<span>Hilo cerrado</span>@endif
                <a href="{{ $post->isVisible() ? route('posts.show', $post) : route('admin.target', ['post', $post->id]) }}">Ver hilo</a>
                <a href="{{ route('admin.history', ['q' => $item->id]) }}">Consultar historial</a>
            </div>
            <div class="rich-text section-rule">{{ $body }}</div>
        </section>
        <section class="section-rule">
            <h2>Acción de moderación</h2>
            <form method="post" action="{{ route('admin.target.change', [$kind, $item->id]) }}" class="form-stack" data-confirm="¿Aplicar esta acción de moderación?">
                @csrf @method('PATCH')
                <div>
                    <label for="moderation-action">Acción</label>
                    <select name="action" id="moderation-action">
                        @foreach($kind === 'post' ? ['hide', 'restore', 'remove', 'close', 'reopen'] : ['hide', 'restore', 'remove'] as $action)
                            <option value="{{ $action }}">{{ $actions[$action] }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label for="moderation-reason">Motivo</label><textarea name="reason" id="moderation-reason" rows="3" required maxlength="1500"></textarea></div>
                <button type="submit" class="primary">Aplicar acción</button>
            </form>
        </section>
        @if($kind === 'post')
            <section class="section-rule">
                <h2>Corregir clasificación</h2>
                <form method="post" action="{{ route('admin.posts.classification', $post->id) }}" class="form-stack">
                    @csrf @method('PATCH')
                    <div>
                        <label for="category_id">Categoría</label>
                        <select name="category_id" id="category_id" required>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected($category->id === $post->category_id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <fieldset>
                        <legend>Etiquetas (de 1 a 5)</legend>
                        <div class="tag-options">
                            @foreach($tags as $tag)
                                <label><input name="tags[]" type="checkbox" value="{{ $tag->id }}" @checked(in_array($tag->id, $post->tags->modelKeys(), true))> {{ $tag->name }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                    <div><label for="classification-reason">Motivo del cambio</label><textarea name="reason" id="classification-reason" rows="2" required maxlength="1500"></textarea></div>
                    <button type="submit">Guardar clasificación</button>
                </form>
            </section>
        @endif
    </div>
</x-admin-layout>
