<x-admin-layout title="Familias de insignias">
    <div class="reading">
        <nav class="profile-tabs" aria-label="Sección de insignias">
            <a href="{{ route('admin.badges') }}">Insignias</a>
            <a href="{{ route('admin.badge-families') }}" aria-current="page">Familias</a>
        </nav>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1>Familias de insignias</h1>
                <p class="muted">Agrupa niveles con una misma condición y mantiene un único nivel activo por usuario.</p>
            </div>
            <a class="button primary" href="{{ route('admin.badge-families.create') }}">Crear familia</a>
        </div>
        <form method="get" class="form-inline mt-4">
            <label for="family-search">Buscar</label>
            <input id="family-search" name="search" value="{{ $search }}" placeholder="Nombre o identificador">
            <button type="submit">Buscar</button>
        </form>
        <div class="table-region mt-4" tabindex="0" role="region" aria-label="Familias">
            <table>
                <thead><tr><th>Nombre</th><th>Condición</th><th>Niveles</th><th>Usuarios únicos</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                    @forelse($families as $family)
                        <tr>
                            <td><strong>{{ $family->name }}</strong><br><small class="muted">{{ $family->slug }}</small></td>
                            <td>{{ \App\Support\BadgeConditionCatalog::get($family->rule_type)['label'] }}</td>
                            <td>{{ $family->badges_count }}</td>
                            <td>{{ $family->users_count }}</td>
                            <td>{{ $family->is_active ? 'Activa' : 'Inactiva' }}</td>
                            <td><a href="{{ route('admin.badge-families.show', $family) }}">Gestionar</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Todavía no hay familias configuradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
