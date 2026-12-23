<x-layout title="Verificar correo">
    <section class="auth-panel">
        <h1>Verifica tu correo electrónico</h1>
        @if(auth()->user()->hasVerifiedEmail())
            <p>Tu correo ya está verificado. <a href="{{ route('home') }}">Volver al foro</a></p>
        @else
            <p>Abre el enlace que enviamos a tu correo para poder participar en el foro.</p>
            <form action="{{ route('verification.send') }}" method="post">
                @csrf
                <button class="primary" type="submit">Reenviar enlace</button>
            </form>
        @endif
        <p><a href="{{ route('account.edit') }}">Configuración de mi cuenta</a></p>
    </section>
</x-layout>
