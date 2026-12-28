<x-admin-layout :title="'Gestionar familia '.$family->name">
    <div class="reading">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2>Familia: {{ $family->name }}</h2>
                <p class="muted">{{ $family->description }}</p>
                <p><strong>Condición:</strong> {{ \App\Support\BadgeConditionCatalog::get($family->rule_type)['label'] }} · <strong>{{ $family->is_permanent ? 'Permanente' : 'Recalculable' }}</strong></p>
            </div>
            <div class="flex gap-2">
                <a class="button" href="{{ route('admin.badge-families.edit', $family) }}">Editar familia</a>
                <a class="button primary" href="{{ route('admin.badges.create', ['family' => $family->id]) }}">Agregar nivel</a>
            </div>
        </div>
        <section class="section-rule mt-5">
            <h2>Niveles</h2>
            <p class="muted">El nivel se calcula por la cantidad requerida; no se introduce manualmente.</p>
            <div class="table-region" tabindex="0" role="region" aria-label="Niveles de la familia">
                <table>
                    <thead><tr><th>Nivel</th><th>Imagen</th><th>Nombre</th><th>Color</th><th>Requisito</th><th>Usuarios actuales</th><th>Estado</th><th>Acciones</th></tr></thead>
                    <tbody>
                        @forelse($family->badges as $index => $badge)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td><span class="badge-icon" style="--badge-color: {{ $badge->color }}">
                                    @if($badge->icon_path)
                                        <img src="{{ $badge->iconUrl() }}" loading="lazy" alt="">
                                    @else
                                        {!! $badge->icon_svg !!}
                                    @endif
                                </span></td>
                                <td>{{ $badge->name }}</td>
                                <td><span class="color-swatch" style="background: {{ $badge->color }}"></span>{{ $badge->color }}</td>
                                <td>{{ $badge->rule_value }} {{ \App\Support\BadgeConditionCatalog::get($family->rule_type)['unit'] }}</td>
                                <td>{{ $badge->users_count }}</td>
                                <td>{{ $badge->is_active ? 'Activo' : 'Inactivo' }}</td>
                                <td class="flex gap-2">
                                    <a href="{{ route('admin.badges.manage', $badge) }}">Gestionar</a>
                                    <form method="post" action="{{ route('admin.badge-families.levels.unlink', [$family, $badge]) }}" data-confirm="¿Desvincular este nivel? La insignia quedará independiente." data-confirm-danger="true">
                                        @csrf
                                        <button type="submit" class="link-button">Desvincular</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="muted">Agrega una insignia nueva o vincula una existente para crear el primer nivel.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <section class="section-rule mt-5">
            <h2>Vincular insignia existente</h2>
            <form method="post" action="{{ route('admin.badge-families.levels.link', $family) }}" class="form-inline">
                @csrf
                <label for="family-badge-id">Insignia compatible</label>
                <select id="family-badge-id" name="badge_id" required>
                    <option value="">Selecciona una insignia numérica sin familia</option>
                    @foreach($compatibleBadges as $candidate)
                        <option value="{{ $candidate->id }}">{{ $candidate->name }} · {{ $candidate->rule_value }}</option>
                    @endforeach
                </select>
                <button class="button" type="submit">Vincular</button>
            </form>
        </section>
        <section class="section-rule mt-5">
            <h2>Eliminar familia</h2>
            <p class="muted">Las insignias quedarán independientes. Las asignaciones automáticas de la familia se retirarán y el historial se conservará.</p>
            <form method="post" action="{{ route('admin.badge-families.destroy', $family) }}" class="form-stack" data-confirm="¿Eliminar esta familia y conservar sus insignias como independientes?" data-confirm-danger="true">
                @csrf @method('DELETE')
                <input type="hidden" name="confirm_impact" value="1">
                <label for="family-delete-reason">Motivo</label>
                <textarea id="family-delete-reason" name="reason" rows="2" maxlength="1500" required></textarea>
                <button type="submit" class="danger">Eliminar familia</button>
            </form>
        </section>
    </div>
</x-admin-layout>
