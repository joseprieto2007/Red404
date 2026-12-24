<x-layout title="Mi cuenta">
    <header class="account-heading">
        <h1>Mi cuenta</h1>
        <form action="{{ route('logout') }}" method="post">
            @csrf
            <button class="icon-label" type="submit"><x-ui-icon name="logout" /> Cerrar sesión</button>
        </form>
    </header>
    <div class="account-layout">
        <nav class="account-nav" aria-label="Configuración de la cuenta">
            <p class="sidebar-label">Configuración</p>
            <ul>
                <li><a class="icon-label" href="#perfil"><x-ui-icon name="user" /> Perfil público</a></li>
                <li><a class="icon-label" href="#correo"><x-ui-icon name="mail" /> Correo electrónico</a></li>
                <li><a class="icon-label" href="#contrasena"><x-ui-icon name="lock" /> Contraseña</a></li>
                <li><a class="icon-label" href="#sesiones"><x-ui-icon name="devices" /> Sesiones</a></li>
                <li class="account-nav-danger"><a class="icon-label" href="#eliminar-cuenta"><x-ui-icon name="trash" /> Eliminar mi cuenta</a></li>
            </ul>
            <p class="sidebar-label">Accesos</p>
            <ul>
                <li><a class="icon-label" href="{{ route('posts.saved') }}"><x-ui-icon name="bookmark" /> Guardados</a></li>
                @can('moderate', \App\Models\User::class)
                    <li><a class="icon-label" href="{{ route('admin.reports') }}"><x-ui-icon name="shield" /> Moderación</a></li>
                @endcan
            </ul>
        </nav>
        <div class="reading min-w-0">
            @unless($user->hasVerifiedEmail())
                <p class="notice">Tu correo está pendiente de verificación. <a href="{{ route('verification.notice') }}">Verificar correo</a></p>
            @endunless
            @if($user->suspended_until?->isFuture())
                <p class="notice">Tu participación está suspendida hasta {{ $user->suspended_until->format('d/m/Y H:i') }} UTC.</p>
            @endif
            @if($user->denied_permissions !== null && $user->denied_permissions !== [])
                <p class="notice">Permisos de participación retirados:
                    {{ implode(', ', array_intersect_key(\App\Models\User::PARTICIPATION_PERMISSIONS, array_flip($user->denied_permissions))) }}.
                </p>
            @endif
            <section class="section-rule" id="perfil" tabindex="-1">
                <h2>Perfil público</h2>
                <p><a href="{{ route('users.show', $user->username) }}">{{ '@'.$user->username }}</a></p>
                <form action="{{ route('account.profile') }}" method="post" enctype="multipart/form-data" class="form-stack">
                    @csrf @method('PATCH')
                    <div><label for="name">Nombre visible</label><input id="name" name="name" maxlength="80" value="{{ old('name', $user->name) }}" required></div>
                    <div><label for="bio">Biografía</label><textarea id="bio" name="bio" maxlength="1000" rows="3">{{ old('bio', $user->bio) }}</textarea></div>
                    <div><label for="github_url">Perfil de GitHub</label><input id="github_url" name="github_url" type="url" value="{{ old('github_url', $user->github_url) }}"></div>
                    <div><label for="website_url">Sitio web</label><input id="website_url" name="website_url" type="url" value="{{ old('website_url', $user->website_url) }}"></div>
                    <div><label for="avatar">Avatar (JPEG, PNG o WebP; hasta 2 MB)</label><input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp"></div>
                    <button class="primary" type="submit">Guardar perfil</button>
                </form>
            </section>
            <section class="section-rule" id="correo" tabindex="-1">
                <h2>Correo electrónico privado</h2>
                <form action="{{ route('account.email') }}" method="post" class="form-stack">
                    @csrf @method('PATCH')
                    <div><label for="account-email">Correo electrónico</label><input type="email" id="account-email" name="email" value="{{ old('email', $user->email) }}" required></div>
                    <x-password-field prefix="email-" />
                    <button type="submit">Cambiar correo</button>
                </form>
            </section>
            <section class="section-rule" id="contrasena" tabindex="-1">
                <h2>Contraseña</h2>
                <form action="{{ route('account.password') }}" method="post" class="form-stack">
                    @csrf @method('PATCH')
                    <x-password-field name="current_password" label="Contraseña actual" />
                    <x-password-field prefix="update-" label="Contraseña nueva" autocomplete="new-password" />
                    <x-password-field prefix="update-" name="password_confirmation" label="Repite la nueva contraseña" autocomplete="new-password" />
                    <button type="submit">Cambiar contraseña</button>
                </form>
            </section>
            <section class="section-rule" id="sesiones" tabindex="-1">
                <h2>Sesiones</h2>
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
            <section class="section-rule" id="eliminar-cuenta" tabindex="-1">
                <h2>Eliminar mi cuenta</h2>
                <p>Se eliminarán tus datos privados y se conservarán tus aportaciones públicas sin asociarlas a tu cuenta.</p>
                <form action="{{ route('account.destroy') }}" method="post" class="form-stack">
                    @csrf @method('DELETE')
                    <x-password-field prefix="delete-" />
                    <button class="danger" type="submit">Eliminar mi cuenta permanentemente</button>
                </form>
            </section>
        </div>
    </div>
</x-layout>
