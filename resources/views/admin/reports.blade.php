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
    <div class="table-region" tabindex="0" role="region" aria-label="Reportes de la comunidad">
        <table>
            <thead>
                <tr><th scope="col">Contenido</th><th scope="col">Motivo y detalle</th><th scope="col">Reportó</th><th scope="col">Fecha (UTC)</th><th scope="col">Revisión</th></tr>
            </thead>
            <tbody>
                @foreach($reports as $report)
                    <tr>
                        <td><a href="{{ route('admin.target', [$report->target_type, $report->target_id]) }}">{{ $kinds[$report->target_type] }} #{{ $report->target_id }}</a></td>
                        <td>{{ $reasons[$report->reason] }} @if($report->detail)<p>{{ $report->detail }}</p>@endif</td>
                        <td>{{ $report->reporter ? '@'.$report->reporter : 'Cuenta eliminada' }}</td>
                        <td>{{ $report->created_at }}</td>
                        <td>
                            @if($report->status === 'pending')
                                <details>
                                    <summary>Revisar reporte #{{ $report->id }}</summary>
                                    <form method="post" action="{{ route('admin.reports.review', $report->id) }}" class="form-stack" data-confirm="¿Registrar esta decisión?">
                                        @csrf @method('PATCH')
                                        <div>
                                            <label for="decision-{{ $report->id }}">Decisión</label>
                                            <select id="decision-{{ $report->id }}" name="status"><option value="resolved">Resolver</option><option value="dismissed">Desestimar</option></select>
                                        </div>
                                        <div>
                                            <label for="resolution-{{ $report->id }}">Resolución</label>
                                            <textarea name="resolution" id="resolution-{{ $report->id }}" rows="2" maxlength="2000" required></textarea>
                                        </div>
                                        <button type="submit">Registrar revisión</button>
                                    </form>
                                </details>
                            @else
                                <strong>{{ $statuses[$report->status] }}</strong>
                                <p>{{ $report->resolution }}</p>
                                <span class="muted">{{ $report->reviewer ?? 'Cuenta eliminada' }} · {{ $report->reviewed_at }} UTC</span>
                            @endif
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
</x-admin-layout>
