<x-layout title="Verificar correo" :header="false">
    <a class="auth-brand" href="{{ route('home') }}" aria-label="Volver al inicio de Red404">
        <x-logo />
    </a>
    <div class="auth-shell">
        <section class="auth-card" aria-labelledby="auth-title">
            <header class="auth-heading">
                <h1 id="auth-title">Verifica tu correo electrónico</h1>
            </header>
            <div class="auth-message" role="status">
                @if(auth()->user()->hasVerifiedEmail())
                    <p>Tu correo ya está verificado. <a href="{{ route('home') }}">Volver al foro</a></p>
                @elseif(app()->isLocal() && config('mail.default') === 'log')
                    <p class="notice">En esta instalación local, el correo se guarda en el registro de Laravel y no se envía a tu bandeja de entrada.</p>
                    <p>Busca «Verifica tu correo en Red404» en el registro y abre el enlace en este navegador.</p>
                @else
                    <p>Abre el enlace que enviamos a tu correo para poder participar en el foro. Si no lo encuentras, revisa la carpeta de correo no deseado.</p>
                    <form method="post" action="{{ route('verification.send') }}" class="form-stack">
                        @csrf
                        <button class="primary" type="submit">Reenviar correo de verificación</button>
                    </form>
                    <p class="muted verification-email-change">¿Escribiste mal tu correo? <a href="{{ route('account.edit', ['section' => 'correo']) }}">Cámbialo desde tu cuenta</a>.</p>
                @endif
            </div>
        </section>
    </div>
</x-layout>
