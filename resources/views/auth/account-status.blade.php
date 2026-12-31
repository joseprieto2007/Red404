<x-layout title="Estado de la cuenta" :header="false">
    <a class="auth-brand" href="{{ route('home') }}" aria-label="Volver al inicio de Red404">
        <x-logo />
    </a>
    <div class="auth-shell account-status-shell">
        <section class="auth-card account-status-card" aria-labelledby="auth-title">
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
                @if($appeal?->status === \App\Models\Appeal::STATUS_PENDING)
                    <p class="muted">Ya tienes una apelación pendiente de revisión.</p>
                @elseif($appeal?->status === \App\Models\Appeal::STATUS_REJECTED)
                    <p><strong>Respuesta a tu apelación:</strong> {{ $appeal->resolution }}</p>
                @elseif($appealStatus)
                    <p class="notice">{{ $appealStatus }}</p>
                @endif
                <div class="auth-links">
                    <a href="{{ route('login') }}">Volver a iniciar sesión</a>
                    @if(! $appeal)
                        <a href="#appeal-card">Apelar</a>
                    @endif
                </div>
            </div>
        </section>
        @if(! $appeal)
            <section id="appeal-card" class="auth-card account-appeal-card" aria-labelledby="appeal-title">
                <header class="auth-heading">
                    <h2 id="appeal-title">Apelar la decisión</h2>
                </header>
                <p class="muted">Explica por qué consideras que tu cuenta debe ser habilitada.</p>
                <form method="post" action="{{ route('account.appeal') }}" class="form-stack">
                    @csrf
                    <div>
                        <label for="appeal-reason">Motivo de la apelación</label>
                        <textarea id="appeal-reason" name="reason" rows="4" maxlength="2000" required></textarea>
                    </div>
                    <button class="primary" type="submit">Enviar apelación</button>
                </form>
            </section>
        @endif
    </div>
</x-layout>
