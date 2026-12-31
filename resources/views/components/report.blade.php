@props(['target', 'kind'])
@can('moderate', \App\Models\User::class)
    <a class="discussion-action icon-label" href="{{ route('admin.target', [$kind, $target]) }}"><x-ui-icon name="shield" /> Moderar</a>
@endcan
@if(auth()->user()?->mayParticipate('report'))
    @php($reportKey = $kind.'-'.$target)
    @php($isPreviousReport = old('report_form') === $reportKey)
    <details class="report-menu" @if($isPreviousReport) open @endif>
        <summary class="discussion-action icon-label"><x-ui-icon name="flag" /> Reportar</summary>
        <form action="{{ route('reports.store', [$kind, $target]) }}" method="post" class="form-stack">
            @csrf
            <input type="hidden" name="report_form" value="{{ $reportKey }}">
            <div>
                <label for="report-{{ $kind }}-{{ $target }}">Motivo del reporte</label>
                <select id="report-{{ $kind }}-{{ $target }}" name="reason" required>
                    <option value="">Elige un motivo</option>
                    @foreach(\App\Http\Controllers\ReportController::REASONS as $value => $label)
                        <option value="{{ $value }}" @selected($isPreviousReport && old('reason') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="detail-{{ $kind }}-{{ $target }}">Detalle (opcional)</label>
                <textarea id="detail-{{ $kind }}-{{ $target }}" name="detail" rows="2" maxlength="2000" data-autosize>{{ $isPreviousReport && is_string(old('detail')) ? old('detail') : '' }}</textarea>
            </div>
            <small>Solo el equipo de moderación verá quién envió el reporte.</small>
            <button type="submit">Enviar reporte</button>
        </form>
    </details>
@endif
