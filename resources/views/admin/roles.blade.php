<x-admin-layout title="Roles y permisos">
    <p>Administra los roles, sus permisos y la identidad visual que verán sus publicaciones y perfiles.</p>
    <div class="table-region" tabindex="0" role="region" aria-label="Roles configurados">
        <table>
            <thead>
                <tr><th scope="col">Rol</th><th scope="col">Descripción</th><th scope="col">Permisos</th><th scope="col">Cuentas</th><th scope="col"><span class="sr-only">Acciones</span></th></tr>
            </thead>
            <tbody>
                @foreach($roles as $role)
                    <tr>
                        <th scope="row">
                            <span class="role-swatch" style="--role-color: {{ $role->color }}"></span>
                            {{ $role->displayLabel() }}
                            <small class="muted">{{ $role->name }}</small>
                        </th>
                        <td>{{ $role->description ?: '—' }}</td>
                        <td>{{ $role->permissions_count ?? $role->permissions->count() }}</td>
                        <td>{{ $role->users_count }}</td>
                        <td><a class="button" href="{{ route('admin.roles.edit', $role) }}">Configurar</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-admin-layout>
