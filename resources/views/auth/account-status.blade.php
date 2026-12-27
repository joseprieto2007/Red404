<x-layout title="Estado de la cuenta" :header="false">
    <a class="auth-brand" href="{{ route('home') }}" aria-label="Volver al inicio de Red404">
        <x-logo />
    </a>
    <div class="auth-shell">
        <section class="auth-card" aria-labelledby="auth-title">
            <header class="auth-heading">
                <h1 id="auth-title">{{ $status === 'suspended' ? 'Cuenta suspendida temporalmente' : 'Cuenta bloqueada' }}</h1>
            </header>
            <div class="auth-message">
                @if($status === 'suspended')
                    <p>Tu cuenta está suspendida temporalmente y no puedes iniciar sesión.</p>
                    @if($until)
                        <p><strong>La suspensión termina el {{ $until }}.</strong></p>
                    @endif
                @else
                    <p>Tu cuenta está bloqueada y no puedes iniciar sesión.</p>
                @endif
                @if($reason)
                    <p><strong>Motivo:</strong> {{ $reason }}</p>
                @endif
                @if($appealStatus)
                    <p class="notice">{{ $appealStatus }}</p>
                @elseif($appeal)
                    <p class="muted">Ya tienes una apelación pendiente de revisión.</p>
                @else
                    <div class="auth-links">
                        <a href="{{ route('login') }}">Volver a iniciar sesión</a>
                        <span aria-hidden="true">·</span>
                        <details class="auth-appeal">
                            <summary>Apelar</summary>
                            <form method="post" action="{{ route('account.appeal') }}" class="form-stack">
                                @csrf
                                <div>
                                    <label for="appeal-reason">Motivo de la apelación</label>
                                    <textarea id="appeal-reason" name="reason" rows="4" maxlength="2000" required></textarea>
                                </div>
                                <button class="primary" type="submit">Enviar apelación</button>
                            </form>
                        </details>
                    </div>
                @endif
            </div>
        </section>
    </div>
</x-layout>
