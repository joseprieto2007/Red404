<x-layout :title="$user->name">
    <div class="profile-layout">
        <aside class="profile-sidebar" aria-label="Información del perfil">
            <x-author :user="$user" large />
            @php
                $userRole = $user->roleModel();
            @endphp
            <p class="muted">{{ '@'.$user->username }} · <span @class(['profile-role', 'role-administrator' => $user->role === \App\Models\User::ROLE_ADMINISTRATOR, 'role-moderator' => $user->role === \App\Models\User::ROLE_MODERATOR]) style="--role-color: {{ $userRole?->color ?? '#59636e' }}">{{ $user->roleLabel() }}</span> · {{ \App\Models\User::compactCount($user->followers_count) }} {{ $user->followers_count === 1 ? 'seguidor' : 'seguidores' }}</p>
            @if($user->badges->isNotEmpty() || auth()->user()?->isAdministrator())
                <div class="profile-badges" aria-label="Insignias de {{ $user->name }}">
                    @foreach($user->badges as $badge)
                        <button type="button" class="profile-badge" style="--badge-color: {{ $badge->color }}" data-badge-open="#badge-dialog-{{ $badge->id }}" aria-label="Ver insignia {{ $badge->name }}" title="{{ $badge->name }}">
                            @if($badge->icon_path)
                                <img src="{{ $badge->iconUrl() }}" loading="lazy" alt="">
                            @else
                                {!! $badge->icon_svg !!}
                            @endif
                        </button>
                    @endforeach
                    @if(auth()->user()?->isAdministrator())
                        <a class="profile-badge profile-badge-add" href="{{ route('admin.users.edit', $user) }}" aria-label="Agregar insignia a {{ $user->name }}" title="Agregar insignia"><x-ui-icon name="plus" /></a>
                    @endif
                </div>
                @foreach($user->badges as $badge)
                    <dialog id="badge-dialog-{{ $badge->id }}" class="badge-dialog" style="--badge-color: {{ $badge->color }}">
                        <div class="badge-dialog-content">
                            <button type="button" class="badge-dialog-close" data-badge-close aria-label="Cerrar">×</button>
                            <h2>{{ $badge->name }}</h2>
                            <span class="badge-dialog-icon">
                                @if($badge->icon_path)
                                    <img src="{{ $badge->iconUrl() }}" loading="lazy" alt="">
                                @else
                                    {!! $badge->icon_svg !!}
                                @endif
                            </span>
                            <p>{{ $badge->description }}</p>
                            <p class="badge-dialog-count">
                                @if($badge->users_count === 1)
                                    Insignia única
                                @else
                                    1 de {{ $badge->users_count }} cuentas vinculadas
                                @endif
                            </p>
                            <small class="muted">Asignada a este perfil el {{ \Carbon\Carbon::parse($badge->pivot->awarded_at)->format('d/m/Y') }}</small>
                        </div>
                    </dialog>
                @endforeach
            @endif
            @if($user->bio)
                <div class="profile-bio" data-bio>
                    <p id="profile-bio-text" class="whitespace-pre-line" data-bio-text>{{ $user->bio }}</p>
                    <button type="button" class="profile-bio-toggle" data-bio-toggle aria-controls="profile-bio-text" aria-expanded="false" hidden>Leer más</button>
                </div>
            @endif
            @if($user->github_url || $user->website_url)
                <ul class="profile-links">
                    @if($user->github_url)<li><a class="profile-link icon-label" href="{{ $user->github_url }}" target="_blank" rel="noopener noreferrer nofollow ugc"><x-ui-icon name="github" /> GitHub</a></li>@endif
                    @if($user->website_url)<li><a class="profile-link icon-label" href="{{ $user->website_url }}" target="_blank" rel="noopener noreferrer nofollow ugc"><x-ui-icon name="link" /> Sitio web</a></li>@endif
                </ul>
            @endif
            <p class="profile-joined muted icon-label"><x-ui-icon name="calendar" /> En Red404 desde {{ $user->created_at?->format('d/m/Y') }}</p>
            @if($isOwnProfile)
                <form action="{{ route('logout') }}" method="post" class="profile-logout">
                    @csrf
                    <button class="icon-label" type="submit"><x-ui-icon name="logout" /> Cerrar sesión</button>
                </form>
            @endif
        </aside>
        <section>
            <div class="profile-heading">
                <h1>Actividad <span class="sr-only">de {{ $user->name }}</span></h1>
                <div class="profile-heading-actions">
                    @if(! $isOwnProfile && auth()->user()?->isActive())
                        <div class="profile-follow-actions">
                            @if($isFollowing)
                                <form method="post" action="{{ route('users.unfollow', $user) }}">
                                    @csrf @method('DELETE')
                                    <button class="button primary icon-label" type="submit"><x-ui-icon name="user" /> Dejar de seguir</button>
                                </form>
                                <form method="post" action="{{ route('users.follow-notifications', $user) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="enabled" value="{{ $followNotificationsEnabled ? '0' : '1' }}">
                                    <button class="button primary profile-notification-toggle" type="submit"
                                        aria-label="{{ $followNotificationsEnabled ? 'Desactivar notificaciones' : 'Activar notificaciones' }}"
                                        title="{{ $followNotificationsEnabled ? 'Desactivar notificaciones' : 'Activar notificaciones' }}">
                                        <x-ui-icon name="{{ $followNotificationsEnabled ? 'bell' : 'bell-off' }}" />
                                    </button>
                                </form>
                            @else
                                <form method="post" action="{{ route('users.follow', $user) }}">
                                    @csrf
                                    <button class="button primary icon-label" type="submit"><x-ui-icon name="user" /> Seguir perfil</button>
                                </form>
                            @endif
                        </div>
                    @endif
                    @if($isOwnProfile && $tab === 'posts' && auth()->user()?->mayParticipate('publish'))
                        <a class="button primary icon-label" href="{{ route('posts.create') }}"><x-ui-icon name="plus" /> Crear publicación</a>
                    @elseif($isOwnProfile && $tab === 'posts' && auth()->user()?->hasVerifiedEmail() === false)
                        <a class="button primary icon-label" href="{{ route('posts.create') }}" data-verification-required
                            data-verification-url="{{ route('verification.notice') }}" data-email-url="{{ route('account.edit', ['section' => 'correo']) }}">
                            <x-ui-icon name="plus" /> Crear publicación
                        </a>
                    @endif
                    @if($isOwnProfile)
                        <a class="button primary icon-label" href="{{ route('account.edit') }}">
                            <x-ui-icon name="more" /> Más opciones del perfil
                            @if(($unreadNotifications ?? 0) > 0)
                                <span class="notification-badge" aria-label="{{ $unreadNotifications }} notificaciones sin leer">
                                    {{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}
                                </span>
                            @endif
                        </a>
                    @endif
                </div>
            </div>
            <nav class="profile-tabs" aria-label="Actividad del perfil">
                @foreach(['posts' => 'Publicaciones', 'answers' => 'Comentarios', 'solutions' => 'Soluciones'] as $key => $label)
                    <a href="{{ route('users.show', ['user' => $user->username, 'tab' => $key]) }}" data-list-loading @if($tab === $key) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$key] }}</span></a>
                @endforeach
                @if($isOwnProfile)
                    <a href="{{ route('users.show', ['user' => $user->username, 'tab' => 'drafts']) }}" data-list-loading @if($tab === 'drafts') aria-current="page" @endif>Borradores <span>{{ $counts['drafts'] }}</span></a>
                    <a href="{{ route('users.show', ['user' => $user->username, 'tab' => 'saved']) }}" data-list-loading @if($tab === 'saved') aria-current="page" @endif>Guardados <span>{{ $counts['saved'] }}</span></a>
                @endif
            </nav>
            <div class="paginated-list-state">
                <div class="paginated-list-skeleton" aria-hidden="true">
                    @for($skeletonIndex = 0; $skeletonIndex < 5; $skeletonIndex++)
                        <div class="paginated-skeleton-row"><span class="skeleton-block skeleton-title"></span><span class="skeleton-block skeleton-line"></span><span class="skeleton-block skeleton-meta-line"></span></div>
                    @endfor
                </div>
                <div class="paginated-list-content">
                    @if($tab === 'saved')
                        <x-post-list :posts="$items" />
                    @elseif(in_array($tab, ['posts', 'drafts'], true))
                        <x-post-list :posts="$items" />
                    @else
                        <ul class="profile-comment-list">
                            @forelse($items as $comment)
                                <li class="profile-comment-row">
                                    <div class="profile-comment-kicker">
                                        <span>Comentario en</span>
                                        <time datetime="{{ $comment->created_at?->toAtomString() }}">{{ $comment->created_at?->format('d/m/Y') }}</time>
                                        @if($comment->is_answer)
                                            <span class="profile-comment-status">Solución</span>
                                        @endif
                                    </div>
                                    <h3>
                                        <a href="{{ route('posts.show', $comment->post_id) }}#comment-{{ $comment->id }}">
                                            {{ $comment->post?->title }}
                                        </a>
                                    </h3>
                                    <blockquote class="profile-comment-excerpt">{{ \Illuminate\Support\Str::limit($comment->body, 220) }}</blockquote>
                                    <a class="profile-comment-link" href="{{ route('posts.show', $comment->post_id) }}#comment-{{ $comment->id }}">
                                        Ver conversación
                                    </a>
                                </li>
                            @empty
                                <li class="muted">Todavía no hay actividad pública.</li>
                            @endforelse
                        </ul>
                    @endif
                    {{ $items->links() }}
                </div>
            </div>
        </section>
    </div>
</x-layout>
