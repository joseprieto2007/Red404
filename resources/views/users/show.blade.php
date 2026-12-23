<x-layout :title="$user->name">
    <div class="profile-layout">
        <aside>
            <x-author :user="$user" large />
            <p class="muted">{{ '@'.$user->username }} · {{ $user->roleLabel() }}</p>
            @if($user->bio)<p class="whitespace-pre-line">{{ $user->bio }}</p>@endif
            <ul>
                @if($user->github_url)<li><a href="{{ $user->github_url }}" rel="nofollow ugc">GitHub</a></li>@endif
                @if($user->website_url)<li><a href="{{ $user->website_url }}" rel="nofollow ugc">Sitio web</a></li>@endif
            </ul>
            <p class="muted">En Red404 desde {{ $user->created_at?->format('d/m/Y') }}</p>
        </aside>
        <section>
            <h1>Perfil de {{ $user->name }}</h1>
            <h2 class="section-rule">Participación</h2>
            <p class="muted">Todavía no hay actividad pública.</p>
        </section>
    </div>
</x-layout>
