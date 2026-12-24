<x-layout>
    <section class="home-intro">
        <x-logo class="mx-auto w-36 sm:w-52" />
        @auth
            <h1>¡Bienvenido de regreso, {{ auth()->user()->name }}!</h1>
            <p class="muted">Nos alegra verte de nuevo. ¿Qué vas a aprender o compartir hoy?</p>
        @else
            <h1>Bienvenido a Red404</h1>
            <p class="muted">Aprende, comparte y resuelve tus dudas de programación con la comunidad.</p>
        @endauth
    </section>
    <section class="home-feed" aria-labelledby="publicaciones">
        <div class="feed-heading">
            <h2 id="publicaciones">Publicaciones</h2>
            <a class="button primary" href="{{ route('posts.create') }}">Publicar</a>
        </div>
        <livewire:home-feed />
    </section>
</x-layout>
