@php($user = auth()->user())
<details @class(['header-disclosure', 'header-disclosure-guest' => ! $user]) data-header-disclosure>
    @if($user)
        <summary class="header-trigger header-profile-trigger" aria-label="Menú de perfil: {{ $user->name }}">
            <x-avatar :user="$user" />
            <span>{{ $user->name }}</span>
            <x-ui-icon name="chevron" />
        </summary>
    @else
        <summary class="header-trigger header-theme-trigger" aria-label="Cambiar tema" title="Cambiar tema">
            @foreach(['light', 'dark', 'system'] as $mode)
                <x-ui-icon :name="$mode" :data-theme-mode="$mode" />
            @endforeach
        </summary>
    @endif

    <div class="header-panel">
        @if($user)
            <div class="header-identity">
                <x-avatar :user="$user" />
                <div>
                    <strong>{{ '@'.$user->username }}</strong>
                    <span class="muted">{{ $user->name }}</span>
                </div>
            </div>
            <ul class="header-menu-links">
                <li><a class="icon-label" href="{{ route('users.show', $user->username) }}"><x-ui-icon name="user" /> Ver perfil</a></li>
                <li><a class="icon-label" href="{{ route('posts.saved') }}"><x-ui-icon name="bookmark" /> Guardados</a></li>
                @can('moderate', \App\Models\User::class)
                    <li><a class="icon-label" href="{{ route('admin.reports') }}"><x-ui-icon name="shield" /> Moderación</a></li>
                @endcan
                <li><a class="icon-label" href="{{ route('account.edit') }}" @if(request()->routeIs('account.edit')) aria-current="page" @endif><x-ui-icon name="settings" /> Mi cuenta</a></li>
            </ul>
        @endif

        <div class="header-theme">
            <label class="icon-label" for="header-theme">
                @foreach(['light', 'dark', 'system'] as $mode)
                    <x-ui-icon :name="$mode" :data-theme-mode="$mode" />
                @endforeach
                Tema
            </label>
            <select id="header-theme" data-theme-control>
                <option value="light">Claro</option>
                <option value="dark">Oscuro</option>
                <option value="system">Automático</option>
            </select>
        </div>

        @if($user)
            <form class="header-sign-out" action="{{ route('logout') }}" method="post">
                @csrf
                <button class="icon-label" type="submit"><x-ui-icon name="logout" /> Cerrar sesión</button>
            </form>
        @endif
    </div>
</details>
