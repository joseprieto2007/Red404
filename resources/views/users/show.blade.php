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
            <nav class="flex flex-wrap gap-3" aria-label="Actividad pública">
                @foreach(['posts' => 'Publicaciones', 'answers' => 'Respuestas', 'solutions' => 'Soluciones'] as $key => $label)
                    <a href="{{ route('users.show', ['user' => $user->username, 'tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif>{{ $label }} ({{ $counts[$key] }})</a>
                @endforeach
            </nav>
            @if($tab === 'posts')
                <x-post-list :posts="$items" />
            @else
                <ul class="post-list">
                    @forelse($items as $answer)
                        <li>
                            <h3><a href="{{ route('posts.show', $answer->post_id) }}#answer-{{ $answer->id }}">{{ $answer->post?->title }}</a></h3>
                            <p>{{ \Illuminate\Support\Str::limit($answer->body_text, 160) }}</p>
                            <time class="muted" datetime="{{ $answer->created_at?->toAtomString() }}">{{ $answer->created_at?->format('d/m/Y') }}</time>
                        </li>
                    @empty
                        <li class="muted">Todavía no hay actividad pública.</li>
                    @endforelse
                </ul>
                {{ $items->links() }}
            @endif
        </section>
    </div>
</x-layout>
