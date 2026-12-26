<x-admin-layout :title="'Gestionar '.$entry->name">
    <div class="reading admin-catalog-form-page">
        <section class="section-rule">
            <h2>Editar categoría</h2>
            <x-catalog-form :action="route('admin.catalog.update', ['categories', $entry->id])" :entry="$entry" />
        </section>
        <section class="section-rule">
            <h2>Eliminar categoría</h2>
            <form method="post" action="{{ route('admin.catalog.destroy', ['categories', $entry->id]) }}" class="form-stack" data-confirm="¿Eliminar esta categoría del catálogo?">
                @csrf @method('DELETE')
                <div>
                    <label for="delete-category-reason">Motivo de la eliminación</label>
                    <input name="reason" id="delete-category-reason" maxlength="1500" required>
                </div>
                <button class="danger" type="submit">Eliminar categoría</button>
            </form>
        </section>
    </div>
</x-admin-layout>
