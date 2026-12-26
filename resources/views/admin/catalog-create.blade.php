<x-admin-layout title="Crear categoría">
    <div class="reading admin-catalog-form-page">
        <section class="section-rule">
            <h2>Nueva categoría</h2>
            <x-catalog-form :action="route('admin.catalog.store', 'categories')" />
        </section>
    </div>
</x-admin-layout>
