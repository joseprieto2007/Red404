@php
    $previewName = $previewUser?->name ?? 'José Prieto';
    $previewUsername = $previewUser?->username ?? 'joseprieto';
    $previewFollowers = $previewUser?->followers_count ?? 1;
    $previewBio = $previewUser?->bio ?? 'Estudiante de Análisis y Desarrollo de Software y creador de Red404. Apasionado por el desarrollo web, la arquitectura de software y las bases de datos. Disfruto construir proyectos, compartir conocimientos y aprender de otros desarrolladores.';
    $previewCreatedAt = $previewUser?->created_at?->format('d/m/Y') ?? '24/12/2026';
@endphp
<x-admin-layout :title="$role->exists ? 'Configurar rol' : 'Crear rol'">
    <div class="role-editor-layout">
        <section class="section-rule">
            <h2>{{ $role->exists ? 'Configuración del rol' : 'Nuevo rol' }}</h2>
            <form method="post" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="form-stack">
                @csrf
                @if($role->exists) @method('PATCH') @endif
                <div>
                    <label for="role-name">Identificador</label>
                    <input id="role-name" name="name" value="{{ old('name', $role->name) }}" pattern="[a-z0-9][a-z0-9_-]*" maxlength="80" @disabled($role->exists && in_array($role->name, ['user', 'moderator', 'administrator'], true)) required>
                    @if($role->exists && in_array($role->name, ['user', 'moderator', 'administrator'], true))
                        <input type="hidden" name="name" value="{{ $role->name }}">
                    @endif
                    <small>Se usa internamente; solo minúsculas, números, guiones o guiones bajos.</small>
                </div>
                <div><label for="role-label">Nombre visible</label><input id="role-label" name="label" value="{{ old('label', $role->displayLabel()) }}" maxlength="80" required></div>
                <div><label for="role-description">Descripción opcional</label><textarea id="role-description" name="description" rows="3" maxlength="1000">{{ old('description', $role->description) }}</textarea></div>
                <div class="role-color-fields">
                    <div><label for="role-color">Color del perfil</label><input id="role-color" name="color" value="{{ old('color', $role->color) }}" pattern="#[0-9a-fA-F]{6}" maxlength="7" required></div>
                    <div><label for="role-post-color">Color de publicaciones</label><input id="role-post-color" name="post_color" value="{{ old('post_color', $role->post_color) }}" pattern="#[0-9a-fA-F]{6}" maxlength="7"></div>
                </div>
                <label><input type="checkbox" name="post_color_enabled" value="1" @checked(old('post_color_enabled', $role->post_color_enabled))> Usar color en la lista de publicaciones y publicaciones</label>
                <fieldset>
                    <legend>Catálogo de permisos</legend>
                    @foreach($permissionGroups as $group)
                        <div class="permission-group">
                            <h3>{{ $group['label'] }}</h3>
                            @foreach($group['permissions'] as $permission => $label)
                                <label><input type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, old('permissions', $role->permissions?->pluck('name')->all() ?? []), true))> {{ $label }}</label>
                            @endforeach
                        </div>
                    @endforeach
                </fieldset>
                <div class="form-actions">
                    <a class="button" href="{{ route('admin.roles') }}">Cancelar</a>
                    <button class="primary" type="submit">{{ $role->exists ? 'Guardar cambios' : 'Crear rol' }}</button>
                </div>
            </form>
        </section>
        <section class="role-preview-panel" style="--role-color: {{ old('color', $role->color) }}; --post-role-color: {{ old('post_color_enabled', $role->post_color_enabled) ? old('post_color', $role->post_color ?: $role->color) : 'transparent' }}">
            <h2>Vista previa del rol</h2>
            <p class="muted">Así aparecerá el rol en el perfil, una publicación y la lista del foro.</p>

            <div class="role-preview-example">
                <h3>Perfil de ejemplo</h3>
                <div class="role-preview-profile-card">
                    @if($previewUser)
                        <x-avatar :user="$previewUser" class="role-preview-avatar" />
                    @else
                        <span class="role-preview-avatar">JP</span>
                    @endif
                    <h4>{{ $previewName }}</h4>
                    <p class="role-preview-meta">@{{ $previewUsername }} · <strong data-role-preview-label>{{ old('label', $role->displayLabel()) }}</strong> · {{ \App\Models\User::compactCount($previewFollowers) }} {{ $previewFollowers === 1 ? 'seguidor' : 'seguidores' }}</p>
                    @if($previewUser?->badges?->isNotEmpty())
                        <div class="role-preview-badges" aria-label="Insignias reales del perfil">
                            @foreach($previewUser->badges as $badge)
                                <span style="--badge-color: {{ $badge->color }}" title="{{ $badge->name }}">{!! $badge->icon_svg !!}</span>
                            @endforeach
                        </div>
                    @endif
                    <p>{{ \Illuminate\Support\Str::limit($previewBio, 180) }}</p>
                    <a href="#" onclick="return false;">Leer más</a>
                    @if($previewUser?->github_url)
                        <a href="#" onclick="return false;">◉ GitHub</a>
                    @endif
                    <small>▣ En Red404 desde {{ $previewCreatedAt }}</small>
                </div>
            </div>

            <div class="role-preview-example">
                <h3>Publicación de ejemplo</h3>
                <article class="role-preview-post-card">
                    <div class="role-preview-breadcrumb">Foro / {{ $previewPost?->category?->name ?? 'Test' }}</div>
                    <div class="role-preview-kicker"><span>☼ {{ $previewPost ? \App\Models\Post::TYPE_LABELS[$previewPost->type] : 'Aporte' }}</span><span>◇ {{ $previewPost?->tags?->first()?->name ?? 'Test' }}</span></div>
                    <h4>{{ $previewPost?->title ?? 'Lorem text example' }}</h4>
                    <div class="role-preview-author">
                        @if($previewUser)
                            <x-avatar :user="$previewUser" class="role-preview-mini-avatar" />
                        @else
                            <span class="role-preview-mini-avatar">JP</span>
                        @endif
                        <strong style="--role-color: var(--role-color)">{{ $previewName }}</strong>
                        <small>{{ $previewPost?->created_at?->format('d/m/Y H:i') ?? '25/12/2026 23:04' }} UTC</small>
                    </div>
                    <p class="role-preview-post-excerpt">{{ \Illuminate\Support\Str::limit($previewPost?->body_text ?? 'Lorem ipsum dolor sit amet consectetur adipiscing elit parturient pellentesque.', 180) }}</p>
                </article>
            </div>

            <div class="role-preview-example">
                <h3>Vista en lista</h3>
                <article class="role-preview-list-card">
                    <div class="role-preview-list-stats"><strong>0</strong><small>soluciones</small><strong>0</strong><small>Me gusta</small></div>
                    <div>
                        <div class="role-preview-list-kicker">{{ $previewPost ? \App\Models\Post::TYPE_LABELS[$previewPost->type] : 'Aporte' }}&nbsp;&nbsp; {{ $previewPost?->tags?->first()?->name ?? 'Test' }}</div>
                        <h4>{{ $previewPost?->title ?? 'Lorem text example' }}</h4>
                        <p>{{ \Illuminate\Support\Str::limit($previewPost?->body_text ?? 'Lorem ipsum dolor sit amet consectetur adipiscing elit parturient pellentesque, lectus tincidunt porttitor lacus lobortis fermentum conubia.', 180) }}</p>
                        <div class="role-preview-list-footer"><span>{{ $previewPost?->tags?->first()?->name ?? 'test' }}</span><strong style="--role-color: var(--role-color)">◉ {{ $previewName }}</strong><small>{{ $previewPost?->created_at?->format('d/m/Y') ?? '25/12/2026' }}</small></div>
                    </div>
                </article>
            </div>

            <p class="muted">En tema oscuro el sistema aclara automáticamente los colores para conservar el contraste.</p>
        </section>
    </div>
</x-admin-layout>
