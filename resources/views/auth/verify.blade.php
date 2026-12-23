<x-layout title="Verificar correo">
    <section class="auth-panel">
        <h1>Verifica tu correo electrónico</h1>
        @if(auth()->user()->hasVerifiedEmail())
            <p>Tu correo ya está verificado. <a href="{{ route('home') }}">Volver al foro</a></p>
        @else
            @if(app()->isLocal() && config('mail.default') === 'log')
                <p class="notice">En esta instalación local, el correo se guarda en el registro de Laravel y no se envía a tu bandeja de entrada.</p>
                <p>Busca «Verifica tu correo en Red404» en el registro y abre el enlace en este navegador.</p>
            @else
                <p>Abre el enlace que enviamos a tu correo para poder participar en el foro. Si no lo encuentras, revisa la carpeta de correo no deseado.</p>
            @endif
            <form action="{{ route('verification.send') }}" method="post">
                @csrf
                <button class="primary" type="submit">Reenviar enlace</button>
            </form>
        @endif
        <p><a href="{{ route('account.edit') }}">Configuración de mi cuenta</a></p>
    </section>
</x-layout>
