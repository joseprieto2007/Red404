@php($isCategory = $catalog === 'categories')
<x-admin-layout :title="'Crear '.($isCategory ? 'categoría' : 'etiqueta')">
    <div class="reading admin-catalog-form-page">
        <section class="section-rule">
            <h2>Nueva {{ $isCategory ? 'categoría' : 'etiqueta' }}</h2>
            <x-catalog-form :action="route('admin.catalog.store', $catalog)" />
        </section>
    </div>
</x-admin-layout>
