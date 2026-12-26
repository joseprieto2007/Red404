<x-admin-layout title="Roles y permisos">
    <div class="reading">
        <p class="muted">Administra los roles, sus permisos y la identidad visual que verán sus publicaciones y perfiles. Arrastra las filas para definir la jerarquía.</p>
        <form method="post" action="{{ route('admin.roles.reorder') }}" data-role-sort-form>
            @csrf @method('PATCH')
            <div data-role-sort-fields></div>
            <div class="table-region" tabindex="0" role="region" aria-label="Roles configurados">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Nivel</th>
                            <th scope="col">Rol</th>
                            <th scope="col">Descripción</th>
                            <th scope="col">Permisos</th>
                            <th scope="col">Cuentas</th>
                            <th scope="col">Color de publicaciones</th>
                            <th scope="col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody data-role-sort-list>
                        @forelse($roles as $role)
                            <tr draggable="true" data-role-id="{{ $role->id }}" title="Arrastra para cambiar la jerarquía">
                                <td class="numeric">{{ $loop->iteration }}</td>
                                <th scope="row">
                                    <span class="role-swatch" style="--role-color: {{ $role->color }}"></span>
                                    {{ $role->displayLabel() }}
                                    <small class="muted">{{ $role->name }}</small>
                                </th>
                                <td>{{ $role->description ?: '—' }}</td>
                                <td>{{ $role->permissions_count }}</td>
                                <td>{{ $role->users_count }}</td>
                                <td>
                                    @if($role->postColor())
                                        <span class="role-color-value"><span class="role-swatch" style="--role-color: {{ $role->postColor() }}"></span>{{ $role->postColor() }}</span>
                                    @else
                                        <span class="muted">Sin color</span>
                                    @endif
                                </td>
                                <td><a href="{{ route('admin.roles.edit', $role) }}">Gestionar</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="muted">Todavía no hay roles.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($roles->isNotEmpty())
                <button class="primary" type="submit">Guardar jerarquía</button>
            @endif
        </form>
    </div>
</x-admin-layout>
