<x-admin-layout title="Publicaciones">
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
    <div class="table-region" tabindex="0" role="region" aria-label="Publicaciones del foro">
        <table>
            <thead>
                <tr><th scope="col">Publicación</th><th scope="col">Autoría</th><th scope="col">Categoría</th><th scope="col">Visibilidad</th><th scope="col">Participación</th><th scope="col">Acción</th></tr>
            </thead>
            <tbody>
                @foreach($posts as $post)
                    <tr>
                        <td>{{ $post->title }} <small>· {{ \App\Models\Post::TYPE_LABELS[$post->type] }}</small></td>
                        <td><x-author :user="$post->author" /></td>
                        <td>{{ $post->category->name }}</td>
                        <td>{{ $post->trashed() ? 'Retirada' : ($post->hidden_at ? 'Oculta' : 'Visible') }}</td>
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
</x-admin-layout>
