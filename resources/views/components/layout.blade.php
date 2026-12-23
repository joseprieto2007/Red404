@props(['title' => 'Foro de programación'])
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Red404</title>
    <link rel="icon" href="{{ asset('red404-favicon.ico') }}" sizes="any">
    <script>
        (() => {
            let theme = 'light';
            try { theme = localStorage.getItem('red404-theme') || theme; } catch {}
            document.documentElement.dataset.preference = theme;
            document.documentElement.dataset.theme = theme === 'dark' ||
                (theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <header class="site-header">
        <nav class="shell flex flex-wrap items-center gap-x-4 gap-y-2 py-2" aria-label="Navegación principal">
            <a href="{{ route('home') }}" aria-label="Red404, inicio"><x-logo class="w-14" /></a>
            <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Foro</a>
            <span class="grow"></span>
            @auth
                <a href="{{ route('posts.saved') }}">Guardados</a>
                <a href="{{ route('notifications.index') }}">
                    Notificaciones
                    @if($unreadNotifications > 0) ({{ $unreadNotifications }}) @endif
                </a>
                @can('moderate', \App\Models\User::class)
                    <a href="{{ route('admin.reports') }}">Moderación</a>
                @endcan
                <a href="{{ route('account.edit') }}">Mi cuenta</a>
                <form action="{{ route('logout') }}" method="post">@csrf<button type="submit">Salir</button></form>
            @else
                <a href="{{ route('login') }}">Entrar</a>
                <a href="{{ route('register') }}">Registrarme</a>
            @endauth
            <label class="sr-only" for="theme">Tema</label>
            <select id="theme" data-theme-control>
                <option value="light">Claro</option>
                <option value="dark">Oscuro</option>
                <option value="system">Sistema</option>
            </select>
        </nav>
    </header>
    <main id="contenido" class="shell py-6">
        @if(session('status'))
            <p class="notice mb-4" role="status">{{ session('status') }}</p>
        @endif
        @if($errors->any())
            <div class="notice error mb-4" role="alert">
                <strong>Revisa los siguientes datos:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        {{ $slot }}
    </main>
    <footer class="shell site-footer">Red404 · Foro de programación</footer>
    <p class="sr-only" data-copy-feedback role="status"></p>
</body>
</html>
