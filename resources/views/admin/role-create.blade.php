@php
    $previewName = $previewUser?->name ?? 'José Prieto';
    $previewUsername = $previewUser?->username ?? 'joseprieto';
    $previewFollowers = $previewUser?->followers_count ?? 1;
    $previewBio = $previewUser?->bio ?? 'Estudiante de Análisis y Desarrollo de Software y creador de Red404. Apasionado por el desarrollo web, la arquitectura de software y las bases de datos. Disfruto construir proyectos, compartir conocimientos y aprender de otros desarrolladores.';
    $selectedPermissions = old('permissions', $role->exists
        ? $role->permissions?->pluck('name')->all() ?? []
        : array_keys(\App\Models\User::PARTICIPATION_PERMISSIONS));
    $previewPostColor = old('post_color_enabled', $role->post_color_enabled)
        ? old('post_color', $role->post_color ?: $role->color)
        : 'transparent';
    $previewPostAuthorColor = old('post_color', $role->post_color) ?: 'var(--muted)';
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
                    <div>
                        <label for="role-color">Color del perfil</label>
                        <div class="role-color-input">
                            <input id="role-color-picker" type="color" value="{{ old('color', $role->color) }}" aria-label="Seleccionar color del perfil" data-role-color-picker="#role-color">
                            <input id="role-color" name="color" value="{{ old('color', $role->color) }}" pattern="#[0-9a-fA-F]{6}" maxlength="7" placeholder="#0757B5" required>
                        </div>
                    </div>
                    <div>
                        <label for="role-post-color">Color de publicaciones</label>
                        <div class="role-color-input">
                            <input id="role-post-color-picker" type="color" value="{{ old('post_color', $role->post_color ?: $role->color) }}" aria-label="Seleccionar color de publicaciones" data-role-color-picker="#role-post-color">
                            <input id="role-post-color" name="post_color" value="{{ old('post_color', $role->post_color) }}" pattern="#[0-9a-fA-F]{6}" maxlength="7" placeholder="#0757B5">
                        </div>
                    </div>
                </div>
                <label><input type="checkbox" name="post_color_enabled" value="1" @checked(old('post_color_enabled', $role->post_color_enabled))> Usar color en la lista de publicaciones y publicaciones</label>
                <fieldset>
                    <legend>Catálogo de permisos</legend>
                    @foreach($permissionGroups as $group)
                        <div class="permission-group">
                            <h3>{{ $group['label'] }}</h3>
                            @foreach($group['permissions'] as $permission => $label)
                                <label><input type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, $selectedPermissions, true))> {{ $label }}</label>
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
        @if($role->exists && ! in_array($role->name, [\App\Models\User::ROLE_USER, \App\Models\User::ROLE_MODERATOR, \App\Models\User::ROLE_ADMINISTRATOR], true))
            <section class="section-rule">
                <h2>Eliminar rol</h2>
                <p class="muted">Esta acción elimina el rol y desvincula sus cuentas asignadas. No se puede deshacer.</p>
                <form method="post" action="{{ route('admin.roles.destroy', $role) }}" class="form-stack"
                    data-confirm="¿Eliminar completamente este rol y todos sus permisos? Esta acción no se puede deshacer."
                    data-confirm-danger="true">
                    @csrf
                    @method('DELETE')
                    <div>
                        <label for="delete-role-reason">Motivo</label>
                        <textarea id="delete-role-reason" name="reason" rows="2" maxlength="1500" required data-autosize></textarea>
                    </div>
                    <button type="submit" class="danger">Eliminar rol definitivamente</button>
                </form>
            </section>
        @endif
        <section class="role-preview-panel" style="--role-color: {{ old('color', $role->color) }}; --post-role-color: {{ $previewPostColor }}; --post-author-color: {{ $previewPostAuthorColor }}">
            <h2>Vista previa del rol</h2>
            <p class="muted">Así aparecerá el rol en el perfil, una publicación y la lista del foro.</p>

            <div class="role-preview-example">
                <h3>Perfil de ejemplo</h3>
                <aside class="role-preview-real-profile profile-sidebar">
                    @if($previewUser)
                        <x-author :user="$previewUser" large :preview-color="old('color', $role->color)" :preview-role-label="old('label', $role->displayLabel())" />
                    @else
                        <span class="author author-large role-preview-fallback-author"><span class="role-preview-avatar">JP</span><strong>{{ $previewName }}</strong></span>
                    @endif
                    <p class="muted">{{ '@'.$previewUsername }} · <span class="profile-role" data-role-preview-label>{{ old('label', $role->displayLabel()) }}</span> · {{ \App\Models\User::compactCount($previewFollowers) }} {{ $previewFollowers === 1 ? 'seguidor' : 'seguidores' }}</p>
                    @if($previewUser?->badges?->isNotEmpty())
                        <div class="profile-badges" aria-label="Insignias reales de {{ $previewName }}">
                            @foreach($previewUser->badges as $badge)
                                <span class="profile-badge" style="--badge-color: {{ $badge->color }}" title="{{ $badge->name }}">
                                    @if($badge->icon_path)
                                        <img src="{{ $badge->iconUrl() }}" loading="lazy" alt="">
                                    @else
                                        {!! $badge->icon_svg !!}
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    @endif
                    <p class="profile-bio whitespace-pre-line">{{ \Illuminate\Support\Str::limit($previewBio, 180) }}</p>
                </aside>
            </div>

            <div class="role-preview-example">
                <h3>Publicación de ejemplo</h3>
                <article class="role-preview-real-post post-detail">
                    <nav class="post-breadcrumb" aria-label="Ruta de navegación">Foro / {{ $previewPost?->category?->name ?? 'Test' }}</nav>
                    <header class="post-heading">
                        <div class="post-kicker">
                            <span class="post-type post-type-contribution"><span class="post-badge-icon">☼</span><span>{{ $previewPost ? \App\Models\Post::TYPE_LABELS[$previewPost->type] : 'Aporte' }}</span></span>
                            <span class="post-category-badge"><span class="post-badge-icon">◇</span><span>{{ $previewPost?->tags?->first()?->name ?? 'Test' }}</span></span>
                        </div>
                        <h4>{{ $previewPost?->title ?? 'Lorem text example' }}</h4>
                        @if($previewUser)
                            <x-author :user="$previewUser" :preview-color="old('color', $role->color)" :preview-role-label="old('label', $role->displayLabel())" />
                        @endif
                        <small>{{ $previewPost?->created_at?->format('d/m/Y H:i') ?? '25/12/2026 23:04' }} UTC</small>
                    </header>
                    <p class="role-preview-post-excerpt">{{ \Illuminate\Support\Str::limit($previewPost?->body_text ?? 'Lorem ipsum dolor sit amet consectetur adipiscing elit parturient pellentesque.', 180) }}</p>
                </article>
            </div>

            <div class="role-preview-example">
                <h3>Vista en lista</h3>
                <ul class="post-list publication-list role-preview-real-list">
                    <li class="post-row">
                        <div class="post-stats"><div class="post-stat"><strong>0</strong><span>soluciones</span></div><div class="post-stat"><strong>0</strong><span>Me gusta</span></div></div>
                        <div class="post-row-content">
                            <div class="post-row-kicker"><span>{{ $previewPost ? \App\Models\Post::TYPE_LABELS[$previewPost->type] : 'Aporte' }}</span><span>{{ $previewPost?->tags?->first()?->name ?? 'Test' }}</span></div>
                            <h4><a href="#" onclick="return false;">{{ $previewPost?->title ?? 'Lorem text example' }}</a></h4>
                            <p class="post-excerpt">{{ \Illuminate\Support\Str::limit($previewPost?->body_text ?? 'Lorem ipsum dolor sit amet consectetur adipiscing elit parturient pellentesque, lectus tincidunt porttitor lacus lobortis fermentum conubia.', 180) }}</p>
                            <div class="post-row-footer">
                                <ul class="post-row-tags"><li>{{ $previewPost?->tags?->first()?->name ?? 'test' }}</li></ul>
                                <div class="post-row-meta">
                                    @if($previewUser)
                                        <x-author :user="$previewUser" :preview-color="old('color', $role->color)" :preview-role-label="old('label', $role->displayLabel())" />
                                    @endif
                                    <small>{{ $previewPost?->created_at?->format('d/m/Y') ?? '25/12/2026' }}</small>
                                </div>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>

            <p class="muted">En tema oscuro el sistema aclara automáticamente los colores para conservar el contraste.</p>
        </section>
    </div>
</x-admin-layout>
