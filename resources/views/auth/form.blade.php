@php
    [$title, $action] = match($mode) {
        'login' => ['Iniciar sesión', 'login'],
        'register' => ['Crear una cuenta', 'register'],
        'forgot' => ['Recuperar contraseña', 'password.email'],
        'reset' => ['Restablecer contraseña', 'password.update'],
        'confirm' => ['Confirmar contraseña', 'password.confirm'],
    };
@endphp
<x-layout :title="$title" :header="auth()->check()">
    <div class="auth-shell">
        <section class="auth-card" aria-labelledby="auth-title">
            <a class="auth-brand" href="{{ route('home') }}" aria-label="Volver al inicio de Red404">
                <x-logo />
            </a>
            <header class="auth-heading">
                <h1 id="auth-title">{{ $title }}</h1>
                @if($mode === 'login')
                    <p class="muted">Entra para comentar, guardar tus hilos favoritos y seguir participando.</p>
                @elseif($mode === 'register')
                    <p class="muted">Pregunta, responde y forma parte de la comunidad.</p>
                @elseif($mode === 'confirm')
                    <p class="muted">Confirma tu contraseña para continuar con esta acción.</p>
                @elseif($mode === 'forgot')
                    <p class="muted">Escribe tu correo y te enviaremos un enlace para restablecer tu contraseña.</p>
                @endif
            </header>
            <form action="{{ route($action) }}" method="post" @class(['form-stack', 'auth-form', 'auth-register-form' => $mode === 'register'])>
                @csrf
                @if($mode === 'reset')
                    <input type="hidden" name="token" value="{{ request()->route('token') }}">
                @endif
                @if($mode === 'register')
                    <div class="auth-field"><label for="username">Nombre de usuario</label><input id="username" name="username" value="{{ old('username') }}" autocomplete="username" minlength="3" maxlength="40" required></div>
                    <div class="auth-field"><label for="name">Nombre visible</label><input id="name" name="name" value="{{ old('name') }}" autocomplete="nickname" maxlength="80" required></div>
                @endif
                @if($mode !== 'confirm')
                    <div @class(['auth-field', 'auth-field-wide' => $mode === 'register'])><label for="email">Correo electrónico</label><input type="email" id="email" name="email" value="{{ old('email', $mode === 'reset' ? request()->string('email') : '') }}" autocomplete="{{ $mode === 'login' ? 'username' : 'email' }}" maxlength="255" required></div>
                @endif
                @if($mode !== 'forgot')
                    <x-password-field class="auth-field auth-field-wide" :autocomplete="in_array($mode, ['register', 'reset']) ? 'new-password' : 'current-password'" />
                @endif
                @if(in_array($mode, ['register', 'reset']))
                    <x-password-field class="auth-field auth-field-wide" name="password_confirmation" label="Repite la contraseña" autocomplete="new-password" />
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
    </div>
</x-layout>
