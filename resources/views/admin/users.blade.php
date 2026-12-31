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
    <div class="paginated-list-state">
        <div class="paginated-list-skeleton" aria-hidden="true">@for($skeletonIndex = 0; $skeletonIndex < 6; $skeletonIndex++)<div class="paginated-skeleton-row"><span class="skeleton-block skeleton-title"></span><span class="skeleton-block skeleton-line"></span><span class="skeleton-block skeleton-meta-line"></span></div>@endfor</div>
        <div class="paginated-list-content">
    <div data-bulk-scope>
        <x-bulk-action-bar :action="route('admin.users.bulk')" :options="['suspend' => 'Suspender', 'lift' => 'Levantar suspensión', 'disable' => 'Deshabilitar', 'enable' => 'Habilitar']" reason hours submit-label="Actualizar cuentas" />
    <div class="table-region" tabindex="0" role="region" aria-label="Cuentas del foro">
        <table>
            <thead>
                <tr>
                    <th scope="col"><input type="checkbox" data-bulk-select-all aria-label="Seleccionar todas las cuentas visibles"></th><th scope="col">Usuario</th><th scope="col">Rol</th><th scope="col">Estado</th>
                    @if($admin)<th scope="col">Correo privado</th>@endif
                    <th scope="col">Suspensión hasta (UTC)</th><th scope="col">Acción</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                    <tr>
                        <td><input type="checkbox" name="selected[]" value="{{ $user->id }}" data-bulk-item aria-label="Seleccionar cuenta {{ $user->username }}"></td>
                        <td><x-author :user="$user" /> <small>{{ '@'.$user->username }}</small></td>
                        <td>{{ $user->roleLabel() }}</td>
                        <td @class([
                            'admin-status-disabled' => $user->disabled_at !== null,
                            'admin-status-suspended' => $user->disabled_at === null && $user->suspended_until?->isFuture(),
                        ])>{{ $user->disabled_at ? 'Deshabilitada' : ($user->hasVerifiedEmail() ? ($user->isActive() ? 'Activa' : 'Suspendida') : 'Pendiente') }}</td>
                        @if($admin)<td>{{ $user->email }}</td>@endif
                        <td>{{ $user->suspended_until?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td><a href="{{ route('admin.users.edit', $user) }}">Gestionar</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($users->isEmpty())
            <x-table-empty>No hay cuentas para esta búsqueda.</x-table-empty>
        @endif
    </div>
    {{ $users->links() }}
    </div>
        </div>
    </div>
</x-admin-layout>
