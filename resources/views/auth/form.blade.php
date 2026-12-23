@php
    [$title, $action] = match($mode) {
        'login' => ['Iniciar sesión', 'login'],
        'register' => ['Crear una cuenta', 'register'],
        'forgot' => ['Recuperar contraseña', 'password.email'],
        'reset' => ['Restablecer contraseña', 'password.update'],
        'confirm' => ['Confirmar contraseña', 'password.confirm'],
    };
@endphp
<x-layout :title="$title">
    <section class="auth-panel">
        <h1>{{ $title }}</h1>
        @if($mode === 'confirm')
            <p>Confirma tu contraseña para continuar con esta acción.</p>
        @elseif($mode === 'forgot')
            <p>Enviaremos un enlace para restablecer tu contraseña.</p>
        @endif
        <form action="{{ route($action) }}" method="post" class="form-stack">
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
            <p><a href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a></p>
            <p><a href="{{ route('register') }}">Crear una cuenta</a></p>
        @elseif($mode !== 'confirm')
            <p><a href="{{ route('login') }}">Volver a iniciar sesión</a></p>
        @endif
    </section>
</x-layout>
