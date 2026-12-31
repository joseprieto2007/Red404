<x-layout title="Página no encontrada">
    <section class="not-found" aria-labelledby="not-found-title">
        <x-logo class="mx-auto w-36 sm:w-52" aria-hidden="true" />
        <h1 id="not-found-title">Página no encontrada</h1>
        <p class="muted">El enlace puede haber cambiado o la publicación ya no está disponible.</p>
        <a class="button primary icon-label" href="{{ route('home') }}"><x-ui-icon name="back" /> Volver al inicio</a>
    </section>
</x-layout>
