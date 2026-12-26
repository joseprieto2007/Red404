<x-admin-layout :title="$kindLabel.' #'.$item->id">
    <div class="reading admin-target-content">
        <div class="admin-target-grid">
            <section class="admin-target-preview" aria-labelledby="content-title">
                <header class="post-heading">
                    <div class="post-kicker">
                        <span class="post-type">{{ $kindLabel }}</span>
                        <span>{{ $item->trashed() ? 'Retirado' : ($item->hidden_at ? 'Oculto' : 'Publicado') }}</span>
                        @if($post->closed_at)<span>Hilo cerrado</span>@endif
                    </div>
                    <h2 id="content-title" class="admin-target-title">{{ $post->title }}</h2>
                    <div class="post-meta">
                        <x-author :user="$item->author" />
                        <a href="{{ $post->isVisible() ? route('posts.show', $post) : route('admin.target', ['post', $post->id]) }}">Ver hilo</a>
                        <a href="{{ route('admin.history', ['q' => $item->id]) }}">Consultar historial</a>
                    </div>
                </header>
                <div class="rich-text post-body">{{ $body }}</div>
                @if($post->tags->isNotEmpty())
                    <ul class="post-tags admin-target-tags" aria-label="Etiquetas">
                        @foreach($post->tags as $tag)
                            <li><span class="tag">{{ $tag->name }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </section>
            <aside class="admin-target-actions" aria-label="Acciones de moderación">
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
                        <div><label for="moderation-reason">Motivo</label><textarea name="reason" id="moderation-reason" rows="3" required maxlength="1500" data-autosize></textarea></div>
                        <button type="submit" class="primary">Aplicar acción</button>
                    </form>
                    @if($kind === 'post')
                        <x-post-pin-dialog :post="$post" button-class="button" button-text="{{ $post->pinned_until?->isFuture() ? 'Editar fijado' : 'Fijar publicación' }}" />
                        @can('administer', \App\Models\User::class)
                            <form method="post" action="{{ route('admin.posts.destroy', $post->id) }}" class="form-stack" data-confirm="¿Eliminar definitivamente esta publicación? Esta acción no se puede deshacer." data-confirm-danger="true">
                                @csrf @method('DELETE')
                                <div><label for="delete-post-reason">Motivo de la eliminación definitiva</label><textarea name="reason" id="delete-post-reason" rows="2" maxlength="1500" required data-autosize></textarea></div>
                                <button type="submit" class="danger">Eliminar definitivamente</button>
                            </form>
                        @endcan
                    @endif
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
                            <div class="composer-tags">
                                <span class="form-label">Etiquetas</span>
                                <div class="tag-input" data-tag-input data-max="5" data-tag-name="tag_names[]" data-empty-placeholder="Escribe una etiqueta y pulsa Enter">
                                    <ul class="tag-chips" data-tag-chips aria-label="Etiquetas de la publicación">
                                        @foreach($post->tags as $tag)
                                            <li class="tag-chip" data-tag-chip data-tag-name="{{ $tag->name }}">
                                                <span>{{ $tag->name }}</span>
                                                <button type="button" data-tag-remove aria-label="Quitar {{ $tag->name }}">
                                                    <x-ui-icon name="close" />
                                                </button>
                                                <input type="hidden" name="tag_names[]" value="{{ $tag->name }}">
                                            </li>
                                        @endforeach
                                    </ul>
                                    <label class="sr-only" for="classification-tags">Añadir etiqueta</label>
                                    <input type="text" id="classification-tags" class="tag-entry" data-tag-entry maxlength="80"
                                        placeholder="Escribe una etiqueta y pulsa Enter" autocomplete="off">
                                </div>
                                <p class="muted">Hasta cinco etiquetas. Pulsa Enter para añadir cada una.</p>
                                <p class="tag-feedback field-error" data-tag-feedback role="status" aria-live="polite"></p>
                            </div>
                            <div><label for="classification-reason">Motivo del cambio</label><textarea name="reason" id="classification-reason" rows="2" required maxlength="1500" data-autosize></textarea></div>
                            <button type="submit">Guardar clasificación</button>
                        </form>
                    </section>
                @endif
            </aside>
        </div>
    </div>
</x-admin-layout>
