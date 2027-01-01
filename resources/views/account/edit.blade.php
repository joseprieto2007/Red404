<x-layout title="Mi cuenta">
    <header class="account-heading">
        <h1>Mi cuenta</h1>
    </header>
    <div class="account-layout">
        <div class="account-nav-shell">
            <input class="account-nav-toggle" type="checkbox" id="account-nav-toggle" aria-label="Mostrar u ocultar las opciones de cuenta">
            <label class="account-nav-summary" for="account-nav-toggle">
                <span>Opciones de cuenta</span>
                <span class="account-nav-chevron" aria-hidden="true"></span>
            </label>
            <nav class="account-nav" aria-label="Configuración de la cuenta">
            <p class="sidebar-label">Configuración</p>
            <ul>
                @foreach([
                    'perfil' => ['user', 'Perfil público'],
                    'apariencia' => ['light', 'Apariencia'],
                    'correo' => ['mail', 'Correo electrónico'],
                    'contrasena' => ['lock', 'Contraseña'],
                    'sesiones' => ['devices', 'Sesiones'],
                ] as $key => [$icon, $label])
                    <li @class(['account-nav-danger' => $key === 'eliminar-cuenta'])>
                        <a class="icon-label" href="{{ $key === 'perfil' ? route('account.edit') : route('account.edit', ['section' => $key]) }}"
                            @if($section === $key) aria-current="page" @endif><x-ui-icon :name="$icon" /> {{ $label }}</a>
                    </li>
                @endforeach
            </ul>
            <p class="sidebar-label">Actividad</p>
            <ul>
                @foreach([
                    'me-gusta' => ['heart', 'Me gusta'],
                    'comentarios' => ['comment', 'Comentarios'],
                    'siguiendo' => ['user', 'Siguiendo'],
                    'seguidores' => ['user', 'Seguidores'],
                ] as $key => [$icon, $label])
                    <li>
                        <a class="icon-label" href="{{ route('account.edit', ['section' => $key]) }}"
                            @if($section === $key) aria-current="page" @endif><x-ui-icon :name="$icon" /> {{ $label }}</a>
                    </li>
                @endforeach
            </ul>
            <p class="sidebar-label">Accesos</p>
            <ul>
                <li>
                    <a class="icon-label" href="{{ route('notifications.index') }}">
                        <x-ui-icon name="bell" /> Notificaciones
                        @if($unreadNotifications > 0)<span class="sidebar-count notification-badge" aria-label="{{ $unreadNotifications }} sin leer">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>@endif
                    </a>
                </li>
                @can('moderate', \App\Models\User::class)
                    <li><a class="icon-label" href="{{ route('admin.reports') }}"><x-ui-icon name="shield" /> Moderación</a></li>
                @endcan
            </ul>
            <ul>
                <li class="account-nav-danger">
                    <a class="icon-label" href="{{ route('account.edit', ['section' => 'eliminar-cuenta']) }}"
                        @if($section === 'eliminar-cuenta') aria-current="page" @endif>
                        <x-ui-icon name="trash" /> Eliminar mi cuenta
                    </a>
                </li>
            </ul>
            </nav>
        </div>
        <div class="reading min-w-0">
            @if($user->suspended_until?->isFuture())
                <p class="notice">Tu participación está suspendida hasta {{ $user->suspended_until->format('d/m/Y H:i') }} UTC.</p>
            @endif
            @if($user->denied_permissions !== null && $user->denied_permissions !== [])
                <p class="notice">Permisos de participación retirados:
                    {{ implode(', ', array_intersect_key(\App\Models\User::PARTICIPATION_PERMISSIONS, array_flip($user->denied_permissions))) }}.
                </p>
            @endif
            @switch($section)
            @case('perfil')
            <section class="account-section" aria-labelledby="account-section-title">
                <h2 id="account-section-title">Perfil público</h2>
                <form action="{{ route('account.avatar') }}" method="post" enctype="multipart/form-data" class="avatar-form" data-avatar-form data-avatar-base="{{ route('users.avatar', $user->username) }}">
                    @csrf @method('PATCH')
                    <label class="avatar-picker" for="avatar">
                        <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-avatar-input>
                        <span class="avatar avatar-picker-preview" data-avatar-preview>
                            @if($user->avatar_path)
                                <img src="{{ $user->avatarUrl() }}" alt="">
                            @else
                                {{ $user->initials() }}
                            @endif
                        </span>
                        <span class="avatar-picker-edit" aria-hidden="true"><x-ui-icon name="edit" /></span>
                        <span class="sr-only">Cambiar foto de perfil</span>
                    </label>
                    <div class="avatar-form-copy">
                        <p>Foto de perfil</p>
                        <small class="muted" data-avatar-status>JPEG, PNG o WebP hasta 2 MB. Se guarda automáticamente al elegir una imagen.</small>
                    </div>
                </form>
                <form action="{{ route('account.profile') }}" method="post" class="form-stack">
                    @csrf @method('PATCH')
                    <div><label for="name">Nombre visible</label><input id="name" name="name" maxlength="22" value="{{ old('name', $user->name) }}" required></div>
                    <div class="form-wide"><label for="bio">Biografía</label><textarea id="bio" name="bio" maxlength="1000" rows="3" data-autosize>{{ old('bio', $user->bio) }}</textarea></div>
                    <div><label for="github_url">Perfil de GitHub</label><input id="github_url" name="github_url" type="url" value="{{ old('github_url', $user->github_url) }}"></div>
                    <div><label for="website_url">Sitio web</label><input id="website_url" name="website_url" type="url" value="{{ old('website_url', $user->website_url) }}"></div>
                    <button class="primary" type="submit">Guardar perfil</button>
                </form>
            </section>
            @break
            @case('apariencia')
            <section class="account-section" aria-labelledby="account-section-title">
                <h2 id="account-section-title">Apariencia</h2>
                <p class="muted">Elige cómo quieres ver Red404 en este dispositivo.</p>
                <fieldset class="theme-options">
                    <legend class="sr-only">Tema de la interfaz</legend>
                    @foreach(['light' => ['Claro', 'light'], 'dark' => ['Oscuro', 'dark'], 'system' => ['Automático', 'system']] as $value => [$label, $icon])
                        <label class="theme-option">
                            <input type="radio" name="theme" value="{{ $value }}" data-theme-option>
                            <span class="icon-label"><x-ui-icon :name="$icon" /> {{ $label }}</span>
                        </label>
                    @endforeach
                </fieldset>
                <small>El tema se guarda en este dispositivo.</small>
            </section>
            @break
            @case('correo')
            <section class="account-section" aria-labelledby="account-section-title">
                <h2 id="account-section-title">Correo electrónico privado</h2>
                <form action="{{ route('account.email') }}" method="post" class="form-stack">
                    @csrf @method('PATCH')
                    <div><label for="account-email">Correo electrónico</label><input type="email" id="account-email" name="email" value="{{ old('email', $user->email) }}" required></div>
                    <x-password-field prefix="email-" />
                    <button type="submit">Cambiar correo</button>
                </form>
            </section>
            @break
            @case('contrasena')
            <section class="account-section" aria-labelledby="account-section-title">
                <h2 id="account-section-title">Contraseña</h2>
                <form action="{{ route('account.password') }}" method="post" class="form-stack">
                    @csrf @method('PATCH')
                    <x-password-field name="current_password" label="Contraseña actual" />
                    <x-password-field prefix="update-" label="Contraseña nueva" autocomplete="new-password" />
                    <x-password-field prefix="update-" name="password_confirmation" label="Repite la nueva contraseña" autocomplete="new-password" />
                    <button type="submit">Cambiar contraseña</button>
                </form>
            </section>
            @break
            @case('sesiones')
            <section class="account-section" aria-labelledby="account-section-title">
                <h2 id="account-section-title">Sesiones</h2>
                @if($sessions->isNotEmpty())
                    <ul class="session-list">
                        @foreach($sessions as $connection)
                            <li>
                                {{ $connection->id === $currentSession ? 'Sesión actual' : 'Otra sesión' }}
                                · {{ $connection->ip_address }}
                                · {{ \Illuminate\Support\Facades\Date::createFromTimestamp($connection->last_activity)->format('d/m/Y H:i') }} UTC
                            </li>
                        @endforeach
                    </ul>
                @endif
                <form action="{{ route('account.sessions') }}" method="post" class="form-stack">
                    @csrf @method('DELETE')
                    <x-password-field prefix="sessions-" />
                    <button type="submit">Cerrar las otras sesiones</button>
                </form>
            </section>
            @break
            @case('eliminar-cuenta')
            <section class="account-section" aria-labelledby="account-section-title">
                <h2 id="account-section-title">Eliminar mi cuenta</h2>
                <p>Se eliminarán tus datos privados y se conservarán tus aportaciones públicas sin asociarlas a tu cuenta.</p>
                <form action="{{ route('account.destroy') }}" method="post" class="form-stack">
                    @csrf @method('DELETE')
                    <x-password-field prefix="delete-" />
                    <button class="danger" type="submit">Eliminar mi cuenta permanentemente</button>
                </form>
            </section>
            @break
             @case('me-gusta')
            <section class="account-section" aria-labelledby="account-section-title">
                <h2 id="account-section-title">Publicaciones que te gustan</h2>
                <x-post-list :posts="$items" />
            </section>
            @break
            @case('comentarios')
            <section class="account-section" aria-labelledby="account-section-title">
                <h2 id="account-section-title">Tus comentarios</h2>
                <x-profile-comment-list :comments="$items" />
                {{ $items->links() }}
            </section>
            @break
            @case('siguiendo')
            @case('seguidores')
            <section class="account-section" aria-labelledby="account-section-title">
                <h2 id="account-section-title">{{ $section === 'siguiendo' ? 'Perfiles que sigues' : 'Tus seguidores' }}</h2>
                <ul class="account-user-list">
                    @forelse($items as $person)
                        <li>
                            <x-author :user="$person" />
                            <span class="muted">{{ \App\Models\User::compactCount($person->followers_count) }} {{ $person->followers_count === 1 ? 'seguidor' : 'seguidores' }}</span>
                        </li>
                    @empty
                        <li class="muted">{{ $section === 'siguiendo' ? 'Todavía no sigues a ningún perfil.' : 'Todavía no tienes seguidores.' }}</li>
                    @endforelse
                </ul>
                {{ $items->links() }}
            </section>
            @break
            @endswitch
        </div>
    </div>
</x-layout>
