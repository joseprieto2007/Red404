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
<body @class([
    'site-body',
    'has-email-verification-banner' => auth()->check() && ! auth()->user()->hasVerifiedEmail(),
])>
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
    <main id="contenido" class="shell site-main pt-6 pb-3">
        {{ $slot }}
    </main>
    @if(request()->routeIs('home'))
        <footer class="site-footer">
            <div class="shell">
                <div class="footer-binary-stage">
                    <div class="footer-binary-matrix" role="img" aria-label="Red404">
                        @foreach([
                            '11110 00000 00001 00010 01110 00010',
                            '10001 00000 00001 00110 10001 00110',
                            '10001 01110 01111 01010 10011 01010',
                            '11110 10001 10001 10010 10101 10010',
                            '10100 11111 10001 10010 11001 10010',
                            '10010 10000 10001 11111 10001 11111',
                            '10001 01111 01111 00010 01110 00010',
                        ] as $matrixRowIndex => $matrixRow)
                            @for($microRow = 0; $microRow < 3; $microRow++)
                                <div class="footer-binary-matrix-row">
                                    @foreach(str_split($matrixRow) as $pixelColumn => $pixel)
                                        @for($microColumn = 0; $microColumn < 5; $microColumn++)
                                            @php($binaryColumn = ($pixelColumn * 5) + $microColumn)
                                            @php($binaryRow = ($matrixRowIndex * 3) + $microRow)
                                            @php($binaryNoise = (($binaryRow * 374761393) ^ ($binaryColumn * 668265263)) & 0x7fffffff)
                                            @php($binaryNoise = (($binaryNoise ^ ($binaryNoise >> 13)) * 1274126177) & 0x7fffffff)
                                            <i @class([
                                                'is-on' => $pixel === '1',
                                                'is-start' => $pixel === '1' && $binaryColumn < 49,
                                                'is-end' => $pixel === '1' && $binaryColumn >= 196,
                                            ])>{{ $pixel === '1' ? ($binaryNoise % 100 < 35 ? '0' : '1') : '' }}</i>
                                        @endfor
                                    @endforeach
                                </div>
                            @endfor
                        @endforeach
                    </div>
                </div>
            </div>
        </footer>
    @else
        @if(request()->routeIs('login', 'register', 'password.*', 'verification.*', 'account.status'))
            <x-institutional-footer minimal />
        @else
            <x-institutional-footer />
        @endif
    @endif
    <p class="sr-only" data-copy-feedback role="status"></p>
</body>
</html>
