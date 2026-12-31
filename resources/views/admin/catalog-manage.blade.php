@php($isCategory = $catalog === 'categories')
<x-admin-layout :title="'Gestionar '.$entry->name">
    <div class="reading admin-catalog-form-page">
        <section class="section-rule">
            <h2>Editar {{ $isCategory ? 'categoría' : 'etiqueta' }}</h2>
            <x-catalog-form :action="route('admin.catalog.update', [$catalog, $entry->id])" :entry="$entry" />
        </section>
        <section class="section-rule">
            <h2>Eliminar {{ $isCategory ? 'categoría' : 'etiqueta' }}</h2>
            <form method="post" action="{{ route('admin.catalog.destroy', [$catalog, $entry->id]) }}" class="form-stack" data-confirm="¿Eliminar este elemento del catálogo?" data-confirm-danger="true">
                @csrf @method('DELETE')
                <div>
                    <label for="delete-catalog-reason">Motivo de la eliminación</label>
                    <input name="reason" id="delete-catalog-reason" maxlength="1500" required>
                </div>
                <button class="danger" type="submit">Eliminar {{ $isCategory ? 'categoría' : 'etiqueta' }}</button>
            </form>
        </section>
    </div>
</x-admin-layout>
