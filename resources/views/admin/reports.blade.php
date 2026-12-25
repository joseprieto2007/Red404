<x-admin-layout title="Reportes">
    <x-admin-search :url="route('admin.reports')" label="Buscar reportes">
        <div>
            <label for="report-status">Estado</label>
            <select id="report-status" name="status">
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </x-admin-search>
    <div class="paginated-list-state">
        <div class="paginated-list-skeleton" aria-hidden="true">@for($skeletonIndex = 0; $skeletonIndex < 6; $skeletonIndex++)<div class="paginated-skeleton-row"><span class="skeleton-block skeleton-line"></span><span class="skeleton-block skeleton-line"></span><span class="skeleton-block skeleton-meta-line"></span></div>@endfor</div>
        <div class="paginated-list-content">
    <div data-bulk-scope>
        <x-bulk-action-bar :action="route('admin.reports.bulk')" :options="['resolved' => 'Resolver', 'dismissed' => 'Desestimar']" reason submit-label="Actualizar reportes" />
    <div class="table-region" tabindex="0" role="region" aria-label="Reportes de la comunidad">
        <table>
            <thead>
                <tr><th scope="col"><input type="checkbox" data-bulk-select-all aria-label="Seleccionar todos los reportes visibles"></th><th scope="col">Contenido</th><th scope="col">Motivo</th><th scope="col">Detalle</th><th scope="col">Reportó</th><th scope="col">Fecha (UTC)</th><th scope="col">Acción</th></tr>
            </thead>
            <tbody>
                @foreach($reports as $report)
                    <tr>
                        <td><input type="checkbox" name="selected[]" value="{{ $report->id }}" data-bulk-item aria-label="Seleccionar reporte {{ $report->id }}"></td>
                        <td>{{ $kinds[$report->target_type] }} #{{ $report->target_id }}</td>
                        <td>{{ $reasons[$report->reason] }}</td>
                        <td>
                            @if($report->detail)
                                <span title="{{ $report->detail }}">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($report->detail), 120) }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $report->reporter ? '@'.$report->reporter : 'Cuenta eliminada' }}</td>
                        <td>{{ $report->created_at }}</td>
                        <td>
                            <a href="{{ route('admin.reports.show', $report->id) }}">Gestionar</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($reports->isEmpty())
            <x-table-empty>No hay reportes para esta búsqueda.</x-table-empty>
        @endif
    </div>
    {{ $reports->links() }}
    </div>
        </div>
    </div>
</x-admin-layout>
