<x-admin-layout title="Insignias">
    <div class="reading">
        <p class="muted">Repositorio de insignias disponibles para asignar a las cuentas.</p>
        <div class="table-region" tabindex="0" role="region" aria-label="Insignias">
            <table>
                <thead><tr><th scope="col">Icono</th><th scope="col">Nombre</th><th scope="col">Descripción</th><th scope="col">Estado</th></tr></thead>
                <tbody>
                    @forelse($badges as $badge)
                        <tr>
                            <td><span class="badge-icon" style="--badge-color: {{ $badge->color }}">{!! $badge->icon_svg !!}</span></td>
                            <td>{{ $badge->name }}</td>
                            <td>{{ $badge->description }}</td>
                            <td>{{ $badge->is_active ? 'Disponible' : 'Deshabilitada' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">Todavía no hay insignias.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $badges->links() }}
    </div>
</x-admin-layout>
