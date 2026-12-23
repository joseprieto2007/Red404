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
            try {
                const savedTheme = localStorage.getItem('red404-theme');
                if (['light', 'dark', 'system'].includes(savedTheme)) theme = savedTheme;
            } catch {}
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
            <a href="{{ route('home') }}" aria-label="Red404, inicio" @if(request()->routeIs('home')) aria-current="page" @endif><x-logo class="w-14" /></a>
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
                <div class="header-account">
                    <x-author :user="auth()->user()" />
                    <a class="icon-label" href="{{ route('account.edit') }}" aria-label="Mi cuenta" title="Mi cuenta" @if(request()->routeIs('account.edit')) aria-current="page" @endif>
                        <x-ui-icon name="settings" />
                    </a>
                </div>
                <form action="{{ route('logout') }}" method="post">@csrf<button type="submit">Salir</button></form>
            @else
                <a href="{{ route('login') }}">Entrar</a>
                <a href="{{ route('register') }}">Registrarme</a>
            @endauth
            <button type="button" class="theme-control" data-theme-control>
                <span class="sr-only">Cambiar tema. Tema actual:</span>
                <span class="theme-mode" data-theme-mode="light">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19m0-14-1.5 1.5m-11 11L5 19" />
                    </svg>
                    Claro
                </span>
                <span class="theme-mode" data-theme-mode="dark">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round">
                        <path d="M20.8 15.3A9 9 0 0 1 8.7 3.2a9 9 0 1 0 12.1 12.1Z" />
                    </svg>
                    Oscuro
                </span>
                <span class="theme-mode" data-theme-mode="system">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
                        <rect x="3" y="4" width="18" height="13" rx="2" />
                        <path d="M12 17v4m-4 0h8" />
                    </svg>
                    Automático
                </span>
            </button>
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
