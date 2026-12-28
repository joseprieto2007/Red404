<x-admin-layout :title="'Gestionar '.$badge->name">
    <div class="badge-editor-layout">
        <div class="badge-editor-form-column">
            <section class="section-rule">
                <h2>{{ $badge->rule_type === 'metric' ? 'Gestionar familia' : 'Editar insignia' }}</h2>
                <form method="post" action="{{ route('admin.badges.update', $badge) }}" class="form-stack" enctype="multipart/form-data" data-badge-family-form>
                    @csrf @method('PATCH')
                    @if($badge->rule_type === 'metric')
                        <input type="hidden" name="name" value="{{ $badge->name }}">
                        <p class="muted">Esta familia tiene {{ $levels->count() }} niveles. Edita, añade o elimina niveles desde aquí.</p>
                    @else
                        <div><label for="badge-name">Nombre</label><input id="badge-name" name="name" value="{{ old('name', $badge->name) }}" maxlength="100" required></div>
                        <div><label for="badge-description">Leyenda</label><textarea id="badge-description" name="description" rows="5" maxlength="1000" required>{{ old('description', $badge->description) }}</textarea></div>
                        <div><label for="badge-color">Color hexadecimal del borde de la modal</label><input id="badge-color" name="color" type="text" inputmode="text" pattern="#[0-9a-fA-F]{6}" maxlength="7" value="{{ old('color', $badge->color) }}" required></div>
                    @endif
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
                        <div class="badge-levels-heading">
                            <h3>Niveles de la familia</h3>
                            <button type="button" class="button-secondary" data-badge-level-add>Añadir nivel</button>
                        </div>
                        <div class="badge-level-list" data-badge-level-list>
                            @foreach($levels as $index => $level)
                                <fieldset class="badge-level-row" data-badge-level-row>
                                    <legend>Nivel {{ $index + 1 }}</legend>
                                    <input type="hidden" name="levels[{{ $index }}][id]" value="{{ $level->id }}">
                                    <label>Nombre<input name="levels[{{ $index }}][name]" maxlength="100" value="{{ $level->name }}" required></label>
                                    <label>Umbral<input name="levels[{{ $index }}][threshold]" type="number" min="1" value="{{ $level->threshold }}" required></label>
                                    <label>Color<input name="levels[{{ $index }}][color]" type="text" pattern="#[0-9a-fA-F]{6}" maxlength="7" value="{{ $level->color }}" required></label>
                                    <label>Leyenda<textarea name="levels[{{ $index }}][legend]" rows="5" maxlength="1000" required>{{ $level->legend ?? $level->description }}</textarea></label>
                                    <label>Icono SVG personalizado<textarea name="levels[{{ $index }}][icon_svg]" rows="6" maxlength="100000" placeholder="Deja vacío para conservar el icono actual">{{ $level->icon_svg }}</textarea></label>
                                    <label>Reemplazar icono con archivo<input name="levels[{{ $index }}][icon_file]" type="file" accept=".svg,.webp,image/svg+xml,image/webp"></label>
                                    <button type="button" class="button-secondary" data-badge-level-remove>Eliminar nivel</button>
                                </fieldset>
                            @endforeach
                        </div>
                    @else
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
                            <textarea id="badge-icon-svg" name="icon_svg" rows="8" maxlength="100000" placeholder="Deja vacío para conservar el actual"></textarea>
                        </div>
                    @endif
                    <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $badge->is_active))> Disponible para nuevas asignaciones</label>
                    <button class="primary" type="submit">Guardar cambios</button>
                </form>
            </section>
            <section class="section-rule">
                <h2>Eliminar insignia</h2>
                <p class="muted">Esta acción elimina esta insignia y sus vínculos. Para una familia, usa “Eliminar nivel” y guarda los cambios.</p>
                <form method="post" action="{{ route('admin.badges.destroy', $badge) }}" class="form-stack" data-confirm="¿Eliminar esta insignia y desvincularla de todos los perfiles? Esta acción no se puede deshacer." data-confirm-danger="true">
                    @csrf @method('DELETE')
                    <div><label for="delete-badge-reason">Motivo</label><textarea id="delete-badge-reason" name="reason" rows="3" maxlength="1500" required></textarea></div>
                    <button type="submit" class="danger">Eliminar insignia definitivamente</button>
                </form>
            </section>
        </div>
        <section class="badge-editor-preview-panel">
            <h2>Vista previa de la familia ({{ $levels->count() }})</h2>
            <div class="badge-editor-preview-list">
                @foreach($levels as $level)
                    <div class="badge-editor-modal-preview" style="--badge-color: {{ $level->color }}">
                        <div class="badge-dialog-content">
                            <h2>{{ $level->name }}</h2>
                            <span class="badge-dialog-icon">
                                @if($level->icon_path)
                                    <img src="{{ $level->iconUrl() }}" alt="">
                                @else
                                    {!! $level->icon_svg !!}
                                @endif
                            </span>
                            <p>{{ $level->legend ?? $level->description }}</p>
                            <small class="muted">Umbral: {{ $level->threshold ?? 'Manual' }}</small>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</x-admin-layout>
