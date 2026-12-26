@php($editing = $role->exists)
<x-admin-layout :title="$editing ? 'Configurar rol' : 'Crear rol'">
    <div class="role-editor-layout">
        <section class="section-rule">
            <h2>{{ $editing ? 'Configuración del rol' : 'Nuevo rol' }}</h2>
            <form method="post" action="{{ $editing ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="form-stack">
                @csrf
                @if($editing) @method('PATCH') @endif
                <div>
                    <label for="role-name">Identificador</label>
                    <input id="role-name" name="name" value="{{ old('name', $role->name) }}" pattern="[a-z0-9][a-z0-9_-]*" maxlength="80" @disabled($editing && in_array($role->name, ['user', 'moderator', 'administrator'], true)) required>
                    @if($editing && in_array($role->name, ['user', 'moderator', 'administrator'], true))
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
                    <button class="primary" type="submit">{{ $editing ? 'Guardar cambios' : 'Crear rol' }}</button>
                </div>
            </form>
        </section>
        <section class="role-preview-panel">
            <h2>Vista previa</h2>
            <div class="role-preview-card">
                <span class="role-preview-avatar" style="--role-color: {{ old('color', $role->color) }}">R</span>
                <strong>{{ old('label', $role->displayLabel()) }}</strong>
                <small class="role-preview-profile" style="--role-color: {{ old('color', $role->color) }}">Administrador de ejemplo</small>
                <div class="role-preview-post" style="--post-role-color: {{ old('post_color', $role->post_color ?: $role->color) }}">Una publicación de ejemplo con este rol</div>
            </div>
            <p class="muted">En tema oscuro el sistema aclara automáticamente los colores para conservar el contraste.</p>
        </section>
    </div>
</x-admin-layout>
