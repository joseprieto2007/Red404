@php($title = $catalog === 'categories' ? 'Categorías' : 'Etiquetas')
<x-admin-layout :title="$title">
    <x-admin-search :url="route('admin.catalog.index', $catalog)" :label="'Buscar '.mb_strtolower($title)" />
    <details class="admin-catalog-create">
        <summary><x-ui-icon name="plus" /> {{ $catalog === 'categories' ? 'Crear categoría' : 'Crear etiqueta' }}</summary>
        <x-catalog-form :action="route('admin.catalog.store', $catalog)" />
    </details>
    <div class="paginated-list-state">
        <div class="paginated-list-skeleton" aria-hidden="true">@for($skeletonIndex = 0; $skeletonIndex < 6; $skeletonIndex++)<div class="paginated-skeleton-row"><span class="skeleton-block skeleton-title"></span><span class="skeleton-block skeleton-line"></span><span class="skeleton-block skeleton-meta-line"></span></div>@endfor</div>
        <div class="paginated-list-content">
    <div class="table-region admin-catalog-table" tabindex="0" role="region" aria-label="{{ $title }}">
        <table>
            <thead><tr><th scope="col">Nombre</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
            <tbody>
                @foreach($entries as $entry)
                    <tr>
                        <td>{{ $entry->name }}</td>
                        <td><span @class(['catalog-status', 'is-active' => $entry->is_active])>{{ $entry->is_active ? 'Disponible' : 'Desactivada' }}</span></td>
                        <td>
                            <div class="admin-catalog-actions">
                            <details>
                                <summary><x-ui-icon name="edit" /> Editar</summary>
                                <x-catalog-form :action="route('admin.catalog.update', [$catalog, $entry->id])" :entry="$entry" />
                            </details>
                            <details>
                                <summary class="is-danger"><x-ui-icon name="trash" /> Eliminar</summary>
                                <form method="post" action="{{ route('admin.catalog.destroy', [$catalog, $entry->id]) }}" class="form-stack" data-confirm="¿Eliminar este elemento del catálogo?">
                                    @csrf @method('DELETE')
                                    <div>
                                        <label for="delete-reason-{{ $entry->id }}">Motivo de la eliminación</label>
                                        <input name="reason" id="delete-reason-{{ $entry->id }}" maxlength="1500" required>
                                    </div>
                                    <button class="danger" type="submit">Eliminar</button>
                                </form>
                            </details>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($entries->isEmpty())
            <x-table-empty>No hay elementos para esta búsqueda.</x-table-empty>
        @endif
    </div>
    {{ $entries->links() }}
        </div>
    </div>
</x-admin-layout>
