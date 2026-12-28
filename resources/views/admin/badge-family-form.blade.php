<x-admin-layout :title="($family->exists ? 'Editar familia' : 'Crear familia')">
    <div class="reading">
        <nav class="profile-tabs" aria-label="Sección de insignias">
            <a href="{{ route('admin.badges') }}">Insignias</a>
            <a href="{{ route('admin.badge-families') }}" aria-current="page">Familias</a>
        </nav>
        <h1>{{ $family->exists ? 'Editar familia' : 'Crear familia' }}</h1>
        <form method="post" action="{{ $family->exists ? route('admin.badge-families.update', $family) : route('admin.badge-families.store') }}" class="form-stack">
            @csrf
            @if($family->exists) @method('PATCH') @endif
            <div><label for="family-name">Nombre</label><input id="family-name" name="name" value="{{ old('name', $family->name) }}" maxlength="100" required></div>
            <div><label for="family-description">Descripción administrativa</label><textarea id="family-description" name="description" rows="4" maxlength="1000" required>{{ old('description', $family->description) }}</textarea></div>
            <div>
                <label for="family-rule-type">Condición heredada</label>
                <select id="family-rule-type" name="rule_type" required @disabled($hasLevels)>
                    @foreach($conditions as $key => $label)
                        <option value="{{ $key }}" @selected(old('rule_type', $family->rule_type) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @if($hasLevels)
                    <input type="hidden" name="rule_type" value="{{ $family->rule_type }}">
                    <small class="muted">La condición no puede cambiarse mientras la familia tenga niveles vinculados.</small>
                @endif
            </div>
            <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $family->exists ? $family->is_active : true))> Familia activa</label>
            <label><input type="checkbox" name="is_permanent" value="1" @checked(old('is_permanent', $family->is_permanent))> Conservar el nivel máximo alcanzado si disminuye la métrica</label>
            <label><input type="checkbox" name="notifications_enabled" value="1" @checked(old('notifications_enabled', $family->exists ? $family->notifications_enabled : true))> Notificar los nuevos niveles</label>
            <button class="primary" type="submit">Guardar familia</button>
        </form>
        @if($family->exists)
            <p class="mt-4"><a href="{{ route('admin.badge-families.show', $family) }}">Volver a la gestión de niveles</a></p>
        @endif
    </div>
</x-admin-layout>
