<x-admin-layout title="Apelaciones">
    <x-admin-search :url="route('admin.appeals')" label="Buscar apelaciones">
        <div>
            <label for="appeal-status">Estado</label>
            <select id="appeal-status" name="status">
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </x-admin-search>
    <div class="table-region" tabindex="0" role="region" aria-label="Apelaciones de cuentas">
        <table>
            <thead>
                <tr><th scope="col">Cuenta</th><th scope="col">Apelación</th><th scope="col">Fecha</th><th scope="col">Acción</th></tr>
            </thead>
            <tbody>
                @foreach($appeals as $appeal)
                    <tr>
                        <td>{{ $appeal->user ? '@'.$appeal->user->username : 'Cuenta eliminada' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($appeal->reason), 120) }}</td>
                        <td>{{ $appeal->created_at }}</td>
                        <td><a href="{{ route('admin.appeals.show', $appeal) }}">Gestionar</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($appeals->isEmpty())
            <x-table-empty>No hay apelaciones para esta búsqueda.</x-table-empty>
        @endif
    </div>
    {{ $appeals->links() }}
</x-admin-layout>
