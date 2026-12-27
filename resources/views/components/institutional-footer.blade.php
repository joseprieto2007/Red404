@props(['minimal' => false])

<footer @class(['site-footer', 'site-footer-institutional', 'site-footer-minimal' => $minimal])>
    <div class="shell footer-institutional-inner">
        @if($minimal)
            <div class="footer-minimal-content">
                <a class="footer-logo-link" href="{{ route('home') }}" aria-label="Red404, inicio">
                    <x-logo class="footer-institutional-logo" />
                </a>
                <span>© {{ now()->year }} Red404</span>
                <a href="{{ route('home') }}">Inicio</a>
            </div>
        @else
            <div class="footer-institutional-row">
                <div class="footer-identity">
                    <a class="footer-logo-link" href="{{ route('home') }}" aria-label="Red404, inicio">
                        <x-logo class="footer-institutional-logo" />
                    </a>
                    <span>© {{ now()->year }} Red404</span>
                </div>

                <nav class="footer-navigation" aria-label="Navegación del pie de página">
                    <a href="{{ route('home') }}">Inicio</a>
                    <a href="{{ route('login') }}">Entrar</a>
                    <a href="{{ route('register') }}">Crear cuenta</a>
                    <a href="{{ route('password.request') }}">Recuperar acceso</a>
                </nav>

                <p class="footer-resource">Foro de programación en español</p>
            </div>
        @endif
    </div>
</footer>
