@php($title = $catalog === 'categories' ? 'Categorías' : 'Etiquetas')
<x-admin-layout :title="$title">
    <x-admin-search :url="route('admin.catalog.index', $catalog)" :label="'Buscar '.mb_strtolower($title)">
        @if($catalog === 'categories')
            <div>
                <label for="state">Estado</label>
                <select name="state" id="state">
                    <option value="">Todas</option>
                    <option value="active" @selected(request()->query('state') === 'active')>Disponibles</option>
                    <option value="disabled" @selected(request()->query('state') === 'disabled')>Deshabilitadas</option>
                </select>
            </div>
        @endif
    </x-admin-search>
    <div class="paginated-list-state">
        <div class="paginated-list-skeleton" aria-hidden="true">@for($skeletonIndex = 0; $skeletonIndex < 6; $skeletonIndex++)<div class="paginated-skeleton-row"><span class="skeleton-block skeleton-title"></span><span class="skeleton-block skeleton-line"></span><span class="skeleton-block skeleton-meta-line"></span></div>@endfor</div>
        <div class="paginated-list-content">
    <div data-bulk-scope>
        <x-bulk-action-bar :action="route('admin.catalog.bulk', $catalog)" :options="['disable' => 'Deshabilitar', 'enable' => 'Habilitar', 'remove' => 'Eliminar']" reason submit-label="Actualizar {{ $catalog === 'categories' ? 'categorías' : 'etiquetas' }}" />
    <div class="table-region" tabindex="0" role="region" aria-label="{{ $title }}">
        <table>
            <thead><tr><th scope="col"><input type="checkbox" data-bulk-select-all aria-label="Seleccionar todos los elementos visibles"></th><th scope="col">Nombre</th><th scope="col">Estado</th><th scope="col">Creada (UTC)</th><th scope="col">Deshabilitada desde (UTC)</th><th scope="col">Acciones</th></tr></thead>
            <tbody>
                @foreach($entries as $entry)
                    <tr>
                        <td><input type="checkbox" name="selected[]" value="{{ $entry->id }}" data-bulk-item aria-label="Seleccionar {{ $catalog === 'categories' ? 'categoría' : 'etiqueta' }} {{ $entry->name }}"></td>
                        <td>{{ $entry->name }}</td>
                        <td>{{ $entry->is_active ? 'Disponible' : 'Desactivada' }}</td>
                        <td>{{ $entry->created_at?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $entry->disabled_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td>
                            <a href="{{ route('admin.catalog.manage', [$catalog, $entry->id]) }}">Gestionar</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($entries->isEmpty())
            <x-table-empty>No hay elementos para esta búsqueda.</x-table-empty>
        @endif
    </div>
    </div>
    {{ $entries->links() }}
        </div>
    </div>
</x-admin-layout>
