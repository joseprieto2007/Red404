<x-admin-layout :title="'Gestionar '.$badge->name">
    <div class="badge-editor-layout">
        <div class="badge-editor-form-column">
        <section class="section-rule">
            <h2>Editar insignia</h2>
            <form method="post" action="{{ route('admin.badges.update', $badge) }}" class="form-stack" enctype="multipart/form-data">
                @csrf @method('PATCH')
                <div><label for="badge-name">Nombre</label><input id="badge-name" name="name" value="{{ old('name', $badge->name) }}" maxlength="100" required></div>
                <div><label for="badge-description">Leyenda</label><textarea id="badge-description" name="description" rows="3" maxlength="1000" required>{{ old('description', $badge->description) }}</textarea></div>
                <div><label for="badge-color">Color hexadecimal del borde de la modal</label><input id="badge-color" name="color" type="text" inputmode="text" pattern="#[0-9a-fA-F]{6}" maxlength="7" placeholder="#0757B5" value="{{ old('color', $badge->color) }}" required></div>
                <div>
                    <label for="badge-rule-type">Regla de asignación</label>
                    <select id="badge-rule-type" name="rule_type" required>
                        @foreach(\App\Models\Badge::RULE_TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(old('rule_type', $badge->rule_type) === $key) @disabled(! in_array($key, ['manual', 'role', 'metric'], true) || ($key === 'metric' && $badge->rule_type !== 'metric'))>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @if($badge->rule_type === 'metric')
                    <div>
                        <label for="badge-metric">Variable de progreso</label>
                        <select id="badge-metric" name="metric">
                            @foreach($metrics as $key => $label)
                                <option value="{{ $key }}" @selected(old('metric', $badge->metric) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label for="badge-threshold">Umbral del nivel {{ $badge->level }}</label><input id="badge-threshold" name="threshold" type="number" min="1" value="{{ old('threshold', $badge->threshold) }}" required></div>
                    <div><label for="badge-legend">Leyenda del nivel</label><textarea id="badge-legend" name="legend" rows="3" maxlength="1000" required>{{ old('legend', $badge->legend) }}</textarea></div>
                @endif
                <div>
                    <span>Roles requeridos</span>
                    <div class="badge-rule-options">
                        @foreach($roles as $key => $label)
                            <label><input type="checkbox" name="rule_values[]" value="{{ $key }}" @checked(in_array($key, old('rule_values', $badge->rule_values ?? ($badge->rule_value ? [$badge->rule_value] : [])), true))> {{ $label }}</label>
                        @endforeach
                    </div>
                    <small>Solo se usan cuando la regla es “Por rol”. Puedes seleccionar varios.</small>
                </div>
                <div>
                     <label for="badge-icon-file">Reemplazar archivo SVG o WebP animado</label>
                     <input id="badge-icon-file" name="icon_file" type="file" accept=".svg,.webp,image/svg+xml,image/webp">
                </div>
                <div>
                    <label for="badge-icon-svg">Reemplazar código SVG</label>
                    <textarea id="badge-icon-svg" name="icon_svg" rows="8" maxlength="100000" placeholder="Deja vacío para conservar el actual">{{ old('icon_svg') }}</textarea>
                </div>
                <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $badge->is_active))> Disponible para nuevas asignaciones</label>
                <button class="primary" type="submit">Guardar cambios</button>
            </form>
        </section>
        <section class="section-rule">
            <h2>Eliminar insignia</h2>
            <p class="muted">Esta acción elimina la insignia y la desvincula de todos los perfiles. No se puede deshacer.</p>
            <form method="post" action="{{ route('admin.badges.destroy', $badge) }}" class="form-stack" data-confirm="¿Eliminar esta insignia y desvincularla de todos los perfiles? Esta acción no se puede deshacer." data-confirm-danger="true">
                @csrf @method('DELETE')
                <div><label for="delete-badge-reason">Motivo</label><textarea id="delete-badge-reason" name="reason" rows="2" maxlength="1500" required></textarea></div>
                <button type="submit" class="danger">Eliminar insignia definitivamente</button>
            </form>
        </section>
        </div>
        <section class="badge-editor-preview-panel">
            <h2>Vista previa de la modal</h2>
            <div class="badge-editor-modal-preview" style="--badge-color: {{ $badge->color }}">
                <div class="badge-dialog-content">
                    <h2 id="badge-preview-title">{{ $badge->name }}</h2>
                    <span id="badge-preview-icon" class="badge-dialog-icon">
                        @if($badge->icon_path)
                            <img src="{{ $badge->iconUrl() }}" alt="">
                        @else
                            {!! $badge->icon_svg !!}
                        @endif
                    </span>
                    <p id="badge-preview-description">{{ $badge->description }}</p>
                    <small class="muted">Asignada a este perfil el {{ now()->format('d/m/Y') }}</small>
                </div>
            </div>
        </section>
    </div>
</x-admin-layout>
