<x-admin-layout title="Historial de moderación">
    <x-admin-search :url="route('admin.history')" label="Buscar en el historial" />
    <div class="paginated-list-state">
        <div class="paginated-list-skeleton" aria-hidden="true">@for($skeletonIndex = 0; $skeletonIndex < 6; $skeletonIndex++)<div class="paginated-skeleton-row"><span class="skeleton-block skeleton-line"></span><span class="skeleton-block skeleton-line"></span><span class="skeleton-block skeleton-meta-line"></span></div>@endfor</div>
        <div class="paginated-list-content">
    <div class="table-region" tabindex="0" role="region" aria-label="Historial de moderación">
        <table>
            <thead>
                <tr><th scope="col">Fecha (UTC)</th><th scope="col">Actor</th><th scope="col">Objetivo</th><th scope="col">Acción</th><th scope="col">Motivo</th></tr>
            </thead>
            <tbody>
                @foreach($events as $event)
                    <tr>
                        <td>{{ $event->created_at }}</td>
                        <td>{{ $event->actor ? '@'.$event->actor : 'Sin cuenta asociada' }}</td>
                        <td>
                            @if(in_array($event->target_type, \App\Actions\ModerateContent::TYPES, true))
                                <a href="{{ route('admin.target', [$event->target_type, $event->target_id]) }}">{{ $kinds[$event->target_type] }} #{{ $event->target_id }}</a>
                            @else
                                {{ $kinds[$event->target_type] }} #{{ $event->target_id }}
                            @endif
                        </td>
                        <td>{{ $actions[$event->action] ?? \Illuminate\Support\Str::headline(str_replace('role:', 'Asignar ', $event->action)) }}</td>
                        <td>{{ $event->reason }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($events->isEmpty())
            <x-table-empty>No hay acciones para esta búsqueda.</x-table-empty>
        @endif
    </div>
    {{ $events->links() }}
        </div>
    </div>
</x-admin-layout>
