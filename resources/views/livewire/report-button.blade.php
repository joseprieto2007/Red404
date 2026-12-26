<div class="contents">
    @can('moderate', \App\Models\User::class)
        <a class="discussion-action icon-label" href="{{ route('admin.target', [$kind, $target]) }}"><x-ui-icon name="shield" /> Moderar</a>
    @endcan
    @if($canReport)
        <div @class(['report-menu', 'is-open' => $open]) wire:key="report-menu-{{ $kind }}-{{ $target }}">
            @if($reported)
                <span class="discussion-action action-report is-active icon-label" aria-label="Reporte enviado">
                    <x-ui-icon name="flag" /> Reportado
                </span>
            @else
                <button type="button" @class(['discussion-action', 'action-report', 'is-active' => $open, 'icon-label']) wire:click="$set('open', true)"
                    aria-expanded="{{ $open ? 'true' : 'false' }}">
                    <x-ui-icon name="flag" /> Reportar
                </button>
                @if($open)
                    <form wire:submit="submit" class="form-stack report-form">
                        <div>
                            <label for="report-reason-{{ $kind }}-{{ $target }}">Motivo del reporte</label>
                            <select id="report-reason-{{ $kind }}-{{ $target }}" wire:model="reason" required>
                                <option value="">Elige un motivo</option>
                                @foreach($reasons as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('reason')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="report-detail-{{ $kind }}-{{ $target }}">Detalle (opcional)</label>
                            <textarea id="report-detail-{{ $kind }}-{{ $target }}" wire:model="detail" rows="2" maxlength="2000" data-autosize></textarea>
                            @error('detail')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <small>Solo el equipo de moderación verá quién envió el reporte.</small>
                        <div class="report-form-actions">
                            <button type="submit" class="primary">Enviar reporte</button>
                            <button type="button" class="discussion-action" wire:click="$set('open', false)">Cancelar</button>
                        </div>
                    </form>
                @endif
            @endif
        </div>
    @elseif($verificationRequired)
        <button type="button" class="discussion-action action-report icon-label" data-verification-required
            data-verification-url="{{ route('verification.notice') }}" data-email-url="{{ route('account.edit', ['section' => 'correo']) }}"
            aria-label="Verifica tu correo para reportar">
            <x-ui-icon name="flag" /> Reportar
        </button>
    @endif
</div>
