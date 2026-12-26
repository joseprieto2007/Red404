<x-admin-layout title="Insignias">
    <div class="reading">
        <p class="muted">Repositorio de insignias disponibles para asignar a las cuentas.</p>
        <div class="table-region" tabindex="0" role="region" aria-label="Insignias">
            <table>
                <thead><tr><th scope="col">Icono</th><th scope="col">Nombre</th><th scope="col">Descripción</th><th scope="col">Cuentas</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
                <tbody>
                    @forelse($badges as $badge)
                        <tr>
                            <td><span class="badge-icon" style="--badge-color: {{ $badge->color }}">{!! $badge->icon_svg !!}</span></td>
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
        {{ $badges->links() }}
    </div>
</x-admin-layout>
