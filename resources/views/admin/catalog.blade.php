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
    @if($catalog !== 'categories')
        <details class="section-rule reading">
            <summary>Crear etiqueta</summary>
            <x-catalog-form :action="route('admin.catalog.store', $catalog)" />
        </details>
    @endif
    <div class="paginated-list-state">
        <div class="paginated-list-skeleton" aria-hidden="true">@for($skeletonIndex = 0; $skeletonIndex < 6; $skeletonIndex++)<div class="paginated-skeleton-row"><span class="skeleton-block skeleton-title"></span><span class="skeleton-block skeleton-line"></span><span class="skeleton-block skeleton-meta-line"></span></div>@endfor</div>
        <div class="paginated-list-content">
    <div @if($catalog === 'categories') data-bulk-scope @endif>
        @if($catalog === 'categories')
            <x-bulk-action-bar :action="route('admin.catalog.bulk', 'categories')" :options="['disable' => 'Deshabilitar', 'enable' => 'Habilitar', 'remove' => 'Eliminar']" reason submit-label="Actualizar categorías" />
        @endif
    <div class="table-region" tabindex="0" role="region" aria-label="{{ $title }}">
        <table>
            <thead><tr>@if($catalog === 'categories')<th scope="col"><input type="checkbox" data-bulk-select-all aria-label="Seleccionar todas las categorías visibles"></th>@endif<th scope="col">Nombre</th><th scope="col">Estado</th>@if($catalog === 'categories')<th scope="col">Creada (UTC)</th><th scope="col">Deshabilitada desde (UTC)</th>@endif<th scope="col">Acciones</th></tr></thead>
            <tbody>
                @foreach($entries as $entry)
                    <tr>
                        @if($catalog === 'categories')<td><input type="checkbox" name="selected[]" value="{{ $entry->id }}" data-bulk-item aria-label="Seleccionar categoría {{ $entry->name }}"></td>@endif
                        <td>{{ $entry->name }}</td>
                        <td>{{ $entry->is_active ? 'Disponible' : 'Desactivada' }}</td>
                        @if($catalog === 'categories')
                            <td>{{ $entry->created_at?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ $entry->disabled_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        @endif
                        <td>
                            @if($catalog === 'categories')
                                <a href="{{ route('admin.catalog.manage', [$catalog, $entry->id]) }}">Gestionar</a>
                            @else
                                <details>
                                    <summary>Editar</summary>
                                    <x-catalog-form :action="route('admin.catalog.update', [$catalog, $entry->id])" :entry="$entry" />
                                </details>
                                <details>
                                    <summary>Eliminar</summary>
                                    <form method="post" action="{{ route('admin.catalog.destroy', [$catalog, $entry->id]) }}" class="form-stack" data-confirm="¿Eliminar este elemento del catálogo?">
                                        @csrf @method('DELETE')
                                        <div>
                                            <label for="delete-reason-{{ $entry->id }}">Motivo de la eliminación</label>
                                            <input name="reason" id="delete-reason-{{ $entry->id }}" maxlength="1500" required>
                                        </div>
                                        <button class="danger" type="submit">Eliminar</button>
                                    </form>
                                </details>
                            @endif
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
