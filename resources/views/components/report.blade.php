@props(['target', 'kind'])
@if(auth()->user()?->mayParticipate('report'))
    <details class="report-menu">
        <summary>Reportar</summary>
        <form action="{{ route('reports.store', [$kind, $target]) }}" method="post" class="form-stack">
            @csrf
            <div>
                <label for="report-{{ $kind }}-{{ $target }}">Motivo del reporte</label>
                <select id="report-{{ $kind }}-{{ $target }}" name="reason" required>
                    <option value="">Elige un motivo</option>
                    @foreach(\App\Http\Controllers\ReportController::REASONS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="detail-{{ $kind }}-{{ $target }}">Detalle (opcional)</label>
                <textarea id="detail-{{ $kind }}-{{ $target }}" name="detail" rows="2" maxlength="2000"></textarea>
            </div>
            <small>Solo el equipo de moderación verá quién envió el reporte.</small>
            <button type="submit">Enviar reporte</button>
        </form>
    </details>
@endif
@can('moderate', \App\Models\User::class)
    <a href="{{ route('admin.target', [$kind, $target]) }}">Moderar</a>
@endcan
