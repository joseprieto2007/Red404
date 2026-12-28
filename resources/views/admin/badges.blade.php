<x-admin-layout title="Insignias">
    <div class="reading">
        <nav class="profile-tabs" aria-label="Sección de insignias">
            <a href="{{ route('admin.badges') }}" aria-current="page">Insignias</a>
            <a href="{{ route('admin.badge-families') }}">Familias</a>
        </nav>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1>Insignias</h1>
                <p class="muted">Repositorio de insignias disponibles para asignar a las cuentas.</p>
            </div>
            <a class="button primary" href="{{ route('admin.badges.create') }}">Crear insignia</a>
        </div>
        <form method="post" action="{{ route('admin.badges.reorder') }}" data-badge-sort-form>
            @csrf @method('PATCH')
            <div data-badge-sort-fields></div>
            <div class="table-region" tabindex="0" role="region" aria-label="Insignias">
            <table>
                <thead><tr><th scope="col">Icono</th><th scope="col">Nombre</th><th scope="col">Descripción</th><th scope="col">Cuentas</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
                <tbody data-badge-sort-list>
                    @forelse($badges as $badge)
                        <tr draggable="true" data-badge-id="{{ $badge->id }}" title="Arrastra para cambiar la prioridad">
                            <td><span class="badge-icon" style="--badge-color: {{ $badge->color }}">
                                @if($badge->icon_path)
                                    <img src="{{ $badge->iconUrl() }}" loading="lazy" alt="">
                                @else
                                    {!! $badge->icon_svg !!}
                                @endif
                            </span></td>
                            <td>{{ $badge->name }}</td>
                            <td>{{ $badge->description }}</td>
                            <td>{{ $badge->users_count }}</td>
                            <td>{{ $badge->is_active ? 'Disponible' : 'Deshabilitada' }}</td>
                            <td><a href="{{ route('admin.badges.manage', $badge) }}">Gestionar</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Todavía no hay insignias.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            @if($badges->isNotEmpty())
                <button class="primary" type="submit">Guardar orden</button>
            @endif
        </form>
    </div>
</x-admin-layout>
