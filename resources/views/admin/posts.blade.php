<x-admin-layout title="Publicaciones">
    @php($postBulkOptions = ['hide' => 'Ocultar', 'restore' => 'Restaurar', 'remove' => 'Retirar', 'close' => 'Cerrar hilo', 'reopen' => 'Reabrir hilo'])
    @if(auth()->user()?->isAdministrator())
        @php($postBulkOptions = ['hide' => 'Ocultar', 'restore' => 'Restaurar', 'remove' => 'Retirar', 'delete' => 'Eliminar definitivamente', 'close' => 'Cerrar hilo', 'reopen' => 'Reabrir hilo'])
    @endif
    <x-admin-search :url="route('admin.posts')" label="Buscar publicaciones">
        <div>
            <label for="visibility">Visibilidad</label>
            <select name="visibility" id="visibility">
                <option value="">Todas</option>
                @foreach(['visible' => 'Visibles', 'hidden' => 'Ocultas', 'deleted' => 'Retiradas'] as $key => $label)
                    <option value="{{ $key }}" @selected(request()->query('visibility') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </x-admin-search>
    <div class="paginated-list-state">
        <div class="paginated-list-skeleton" aria-hidden="true">@for($skeletonIndex = 0; $skeletonIndex < 6; $skeletonIndex++)<div class="paginated-skeleton-row"><span class="skeleton-block skeleton-title"></span><span class="skeleton-block skeleton-line"></span><span class="skeleton-block skeleton-meta-line"></span></div>@endfor</div>
        <div class="paginated-list-content">
    <div data-bulk-scope>
        <x-bulk-action-bar :action="route('admin.posts.bulk')" :options="$postBulkOptions" reason submit-label="Actualizar publicaciones" />
    <div class="table-region" tabindex="0" role="region" aria-label="Publicaciones del foro">
        <table>
            <thead>
                <tr><th scope="col"><input type="checkbox" data-bulk-select-all aria-label="Seleccionar todas las publicaciones visibles"></th><th scope="col">Publicación</th><th scope="col">Autoría</th><th scope="col">Categoría</th><th scope="col">Visibilidad</th><th scope="col">Participación</th><th scope="col">Acción</th></tr>
            </thead>
            <tbody>
                @foreach($posts as $post)
                    <tr>
                        <td><input type="checkbox" name="selected[]" value="{{ $post->id }}" data-bulk-item aria-label="Seleccionar publicación {{ $post->id }}"></td>
                        <td>{{ $post->title }} <small>· {{ \App\Models\Post::TYPE_LABELS[$post->type] }}</small></td>
                        <td><x-author :user="$post->author" /></td>
                        <td>{{ $post->category->name }}</td>
                        <td @class(['admin-status-disabled' => $post->trashed() || $post->hidden_at !== null])>{{ $post->trashed() ? 'Retirada' : ($post->hidden_at ? 'Oculta' : 'Visible') }}</td>
                        <td>{{ $post->closed_at ? 'Cerrada' : 'Abierta' }}</td>
                        <td><a href="{{ route('admin.target', ['post', $post->id]) }}">Gestionar</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($posts->isEmpty())
            <x-table-empty>No hay publicaciones para esta búsqueda.</x-table-empty>
        @endif
    </div>
    {{ $posts->links() }}
    </div>
        </div>
    </div>
</x-admin-layout>
