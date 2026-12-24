@php
    [$title, $action] = match($mode) {
        'login' => ['Iniciar sesión', 'login'],
        'register' => ['Crear una cuenta', 'register'],
        'forgot' => ['Recuperar contraseña', 'password.email'],
        'reset' => ['Restablecer contraseña', 'password.update'],
        'confirm' => ['Confirmar contraseña', 'password.confirm'],
    };
    $hasAside = in_array($mode, ['login', 'register'], true);
@endphp
<x-layout :title="$title">
    <div @class(['auth-shell', 'has-aside' => $hasAside])>
        <section class="auth-card" aria-labelledby="auth-title">
            <a class="auth-brand" href="{{ route('home') }}" aria-label="Volver al inicio de Red404">
                <x-logo />
            </a>
            <header class="auth-heading">
                <p class="auth-eyebrow">
                    @if($mode === 'login')
                        Bienvenido de nuevo
                    @elseif($mode === 'register')
                        Únete a la comunidad
                    @elseif($mode === 'forgot')
                        Recupera tu acceso
                    @elseif($mode === 'reset')
                        Nueva contraseña
                    @else
                        Confirma tu identidad
                    @endif
                </p>
                <h1 id="auth-title">{{ $title }}</h1>
                @if($mode === 'login')
                    <p>Entra para comentar, guardar tus hilos favoritos y seguir participando.</p>
                @elseif($mode === 'register')
                    <p>Crea tu cuenta para preguntar, responder y formar parte de la comunidad.</p>
                @elseif($mode === 'confirm')
                    <p>Confirma tu contraseña para continuar con esta acción.</p>
                @elseif($mode === 'forgot')
                    <p>Escribe tu correo y te enviaremos un enlace para restablecer tu contraseña.</p>
                @endif
            </header>
            <form action="{{ route($action) }}" method="post" class="form-stack auth-form">
                @csrf
                @if($mode === 'reset')
                    <input type="hidden" name="token" value="{{ request()->route('token') }}">
                @endif
                @if($mode === 'register')
                    <div><label for="username">Nombre de usuario</label><input id="username" name="username" value="{{ old('username') }}" autocomplete="username" minlength="3" maxlength="40" required><small>No se puede cambiar después.</small></div>
                    <div><label for="name">Nombre visible</label><input id="name" name="name" value="{{ old('name') }}" autocomplete="nickname" maxlength="80" required></div>
                @endif
                @if($mode !== 'confirm')
                    <div><label for="email">Correo electrónico</label><input type="email" id="email" name="email" value="{{ old('email', $mode === 'reset' ? request()->string('email') : '') }}" autocomplete="{{ $mode === 'login' ? 'username' : 'email' }}" maxlength="255" required></div>
                @endif
                @if($mode !== 'forgot')
                    <x-password-field :autocomplete="in_array($mode, ['register', 'reset']) ? 'new-password' : 'current-password'" />
                @endif
                @if(in_array($mode, ['register', 'reset']))
                    <x-password-field name="password_confirmation" label="Repite la contraseña" autocomplete="new-password" />
                @endif
                @if($mode === 'login')
                    <label><input type="checkbox" name="remember" value="1"> Recordarme</label>
                @endif
                <button class="primary" type="submit">{{ $mode === 'forgot' ? 'Enviar enlace' : $title }}</button>
            </form>
            @if($mode === 'login')
                <footer class="auth-footer">
                    <p><a href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a></p>
                    <div class="auth-divider"><span>¿Aún no tienes cuenta?</span></div>
                    <a class="button auth-secondary" href="{{ route('register') }}">Crear una cuenta</a>
                </footer>
            @elseif($mode === 'register')
                <footer class="auth-footer">
                    <div class="auth-divider"><span>¿Ya tienes una cuenta?</span></div>
                    <a class="button auth-secondary" href="{{ route('login') }}">Iniciar sesión</a>
                </footer>
            @elseif($mode !== 'confirm')
                <footer class="auth-footer">
                    <p><a href="{{ route('login') }}">Volver a iniciar sesión</a></p>
                </footer>
            @endif
        </section>
        @if($hasAside)
            <aside class="auth-aside" aria-label="Qué puedes hacer en Red404">
                <p class="auth-aside-kicker">Comunidad de programación</p>
                <h2>Pregunta sin miedo. Aprende en compañía.</h2>
                <ul class="auth-perks">
                    <li>
                        <span class="auth-perk-icon"><x-ui-icon name="comment" /></span>
                        <div><strong>Resuelve tus dudas</strong><span>Publica preguntas y marca las respuestas que te ayudaron.</span></div>
                    </li>
                    <li>
                        <span class="auth-perk-icon"><x-ui-icon name="bookmark" /></span>
                        <div><strong>Guarda lo importante</strong><span>Ten a mano tus hilos y aportes favoritos.</span></div>
                    </li>
                    <li>
                        <span class="auth-perk-icon"><x-ui-icon name="heart" /></span>
                        <div><strong>Comparte lo que sabes</strong><span>Comenta, responde y reconoce las mejores soluciones.</span></div>
                    </li>
                </ul>
                <p class="auth-aside-note"><x-ui-icon name="code" /> Hecho para quienes escriben código.</p>
            </aside>
        @endif
    </div>
</x-layout>
