<x-admin-layout title="Cuentas">
    <x-admin-search :url="route('admin.users')" label="Buscar cuentas">
        <div>
            <label for="state">Estado</label>
            <select name="state" id="state">
                <option value="">Todas</option>
                @foreach($states as $key => $label)
                    <option value="{{ $key }}" @selected(request()->query('state') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        @if($admin)
            <div>
                <label for="role">Rol</label>
                <select name="role" id="role">
                    <option value="">Todos</option>
                    @foreach($roles as $key => $label)
                        <option value="{{ $key }}" @selected(request()->query('role') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </x-admin-search>
    <div class="table-region" tabindex="0" role="region" aria-label="Cuentas del foro">
        <table>
            <thead>
                <tr>
                    <th scope="col">Usuario</th><th scope="col">Rol</th><th scope="col">Estado</th>
                    @if($admin)<th scope="col">Correo privado</th>@endif
                    <th scope="col">Suspensión hasta (UTC)</th><th scope="col">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td><x-author :user="$user" /> <small>{{ '@'.$user->username }}</small></td>
                        <td>{{ $user->roleLabel() }}</td>
                        <td>{{ $user->disabled_at ? 'Deshabilitada' : ($user->hasVerifiedEmail() ? ($user->isActive() ? 'Activa' : 'Suspendida') : 'Pendiente') }}</td>
                        @if($admin)<td>{{ $user->email }}</td>@endif
                        <td>{{ $user->suspended_until?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td><a href="{{ route('admin.users.edit', $user) }}">Gestionar</a></td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $admin ? 6 : 5 }}" class="muted">No hay cuentas para esta búsqueda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</x-admin-layout>
