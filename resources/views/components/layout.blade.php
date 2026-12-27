@props(['title' => 'Foro de programación', 'header' => true])
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Red404</title>
    <link rel="icon" href="{{ asset('red404-favicon.ico') }}" sizes="any">
    @php($roleColors = \App\Models\Role::query()->pluck('color', 'name')->all())
    <style>
        :root {
            --role-user-color: {{ $roleColors['user'] ?? '#59636e' }};
            --role-moderator-color: {{ $roleColors['moderator'] ?? '#0757b5' }};
            --role-administrator-color: {{ $roleColors['administrator'] ?? '#0757b5' }};
        }
        [data-theme="dark"] {
            --role-user-color-dark: color-mix(in srgb, var(--role-user-color) 68%, white);
            --role-moderator-color-dark: color-mix(in srgb, var(--role-moderator-color) 68%, white);
            --role-administrator-color-dark: color-mix(in srgb, var(--role-administrator-color) 68%, white);
        }
    </style>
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
<body @class(['has-email-verification-banner' => auth()->check() && ! auth()->user()->hasVerifiedEmail()])>
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    @if($header)
        <header @class(['site-header', 'site-header-home' => request()->routeIs('home')])>
            @auth
                @unless(auth()->user()->hasVerifiedEmail())
                    <div class="email-verification-banner" role="status">
                        <div class="shell icon-label">
                            <x-ui-icon name="mail" />
                            <span>Tu correo electrónico está pendiente de verificación.</span>
                            <a href="{{ route('verification.notice') }}">Verificar correo</a>
                        </div>
                    </div>
                @endunless
            @endauth
            <nav class="shell flex flex-wrap items-center gap-x-3 gap-y-2 py-3" aria-label="Navegación principal">
                @unless(request()->routeIs('home'))
                    <a href="{{ route('home') }}" aria-label="Red404, inicio"><x-logo class="w-14" /></a>
                @endunless
                <span class="grow"></span>
                @guest
                    <a href="{{ route('login') }}">Entrar</a>
                    <a href="{{ route('register') }}">Registrarme</a>
                @endguest
                @auth
                    <a class="header-profile-trigger" href="{{ route('users.show', auth()->user()->username) }}"
                        aria-label="Mi perfil: {{ auth()->user()->name }}"
                        @if(request()->routeIs('users.show') && request()->route('user')?->is(auth()->user())) aria-current="page" @endif>
                        <x-avatar :user="auth()->user()" />
                        @if(($unreadNotifications ?? 0) > 0)
                            <span class="header-notification-badge" aria-label="{{ $unreadNotifications }} notificaciones sin leer">
                                {{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}
                            </span>
                        @endif
                    </a>
                @endauth
            </nav>
        </header>
    @elseif(auth()->check() && ! auth()->user()->hasVerifiedEmail())
        <div class="email-verification-banner" role="status">
            <div class="shell icon-label">
                <x-ui-icon name="mail" />
                <span>Tu correo electrónico está pendiente de verificación.</span>
                <a href="{{ route('verification.notice') }}">Verificar correo</a>
            </div>
        </div>
    @endif
    @if(session('status') || (isset($errors) && $errors->any()))
        <div class="toast-region">
            @if(session('status'))
                <p class="toast toast-success" role="status" data-toast>
                    <x-ui-icon name="check" />
                    <span>{{ session('status') }}</span>
                </p>
            @endif
            @if(isset($errors) && $errors->any())
                <div class="toast toast-error" role="alert" data-toast>
                    <x-ui-icon name="alert" />
                    <div>
                        <strong>Revisa los siguientes datos:</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </div>
    @endif
    <main id="contenido" class="shell pt-6 pb-3">
        {{ $slot }}
    </main>
    @if(request()->routeIs('home'))
        <footer class="site-footer">
            <div class="shell">
                <div class="footer-binary-stage">
                    <svg class="footer-binary-logo" viewBox="0 0 1000 260" role="img" aria-label="Red404" preserveAspectRatio="xMidYMid meet">
                        <defs>
                            <mask id="footer-binary-mask" maskUnits="userSpaceOnUse">
                                <rect width="1000" height="260" fill="black"/>
                                <text x="500" y="196" fill="white" text-anchor="middle" font-family="system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif" font-size="190" font-weight="600">Red404</text>
                            </mask>
                            <linearGradient id="footer-binary-gradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="var(--footer-bit)" stop-opacity="var(--footer-bit-min)"/>
                                <stop offset="50%" stop-color="var(--footer-bit)" stop-opacity="var(--footer-bit-mid)"/>
                                <stop offset="100%" stop-color="var(--footer-bit)" stop-opacity="var(--footer-bit-max)"/>
                            </linearGradient>
                        </defs>
                        <g mask="url(#footer-binary-mask)" fill="url(#footer-binary-gradient)" aria-hidden="true">
                            @for($binaryRow = 0; $binaryRow < 24; $binaryRow++)
                                @for($binaryColumn = 0; $binaryColumn < 256; $binaryColumn++)
                                    <text x="{{ 1.953 + ($binaryColumn * 3.906) }}" y="{{ 58 + ($binaryRow * 8) }}" text-anchor="middle">{{ (($binaryRow * 17 + $binaryColumn * 31 + ($binaryRow * $binaryColumn * 7)) % 5) === 0 ? '0' : '1' }}</text>
                                @endfor
                            @endfor
                        </g>
                    </svg>
                </div>
            </div>
        </footer>
    @else
        <footer class="shell site-footer site-footer-plain">
            <span class="footer-plain-brand">Red404</span>
            <span aria-hidden="true"> · </span>
            <span>Foro de programación</span>
        </footer>
    @endif
    <p class="sr-only" data-copy-feedback role="status"></p>
</body>
</html>
