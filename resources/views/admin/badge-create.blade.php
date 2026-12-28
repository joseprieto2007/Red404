<x-admin-layout title="Crear insignia">
    <div class="badge-editor-layout">
        <section class="section-rule">
            <h2>Nueva insignia</h2>
            <form method="post" action="{{ route('admin.badges.store') }}" class="form-stack" enctype="multipart/form-data">
                @csrf
                <div><label for="badge-name">Nombre</label><input id="badge-name" name="name" value="{{ old('name') }}" maxlength="100" required><small>En una progresión, el nombre de cada nivel se define abajo.</small></div>
                <div><label for="badge-description">Leyenda predeterminada</label><textarea id="badge-description" name="description" rows="3" maxlength="1000" required>{{ old('description') }}</textarea></div>
                <div><label for="badge-color">Color hexadecimal</label><input id="badge-color" name="color" type="text" inputmode="text" pattern="#[0-9a-fA-F]{6}" maxlength="7" placeholder="#0757B5" value="{{ old('color', '#0757b5') }}" required></div>
                <div>
                    <label for="badge-rule-type">Regla de asignación</label>
                    <select id="badge-rule-type" name="rule_type" required>
                        @foreach(\App\Models\Badge::RULE_TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(old('rule_type', 'manual') === $key) @disabled(! in_array($key, ['manual', 'role', 'metric'], true))>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div data-badge-role-fields>
                    <span>Roles requeridos</span>
                    <div class="badge-rule-options">
                        @foreach($roles as $key => $label)
                            <label><input type="checkbox" name="rule_values[]" value="{{ $key }}" @checked(in_array($key, old('rule_values', []), true))> {{ $label }}</label>
                        @endforeach
                    </div>
                    <small>Solo se usan cuando la regla es “Por rol”. Puedes seleccionar varios.</small>
                </div>
                <div data-badge-metric-fields hidden>
                    <label for="badge-metric">Variable de progreso</label>
                    <select id="badge-metric" name="metric">
                        @foreach($metrics as $key => $label)
                            <option value="{{ $key }}" @selected(old('metric', 'posts') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div data-badge-levels hidden>
                    <div class="badge-levels-heading">
                        <span>Niveles</span>
                        <button type="button" class="button-secondary" data-badge-level-add>Añadir nivel</button>
                    </div>
                    <div data-badge-level-list>
                        @foreach(old('levels', [['threshold' => 1, 'color' => '#0757b5', 'legend' => 'Nivel inicial']]) as $index => $level)
                            <fieldset class="badge-level-row">
                                <legend>Nivel {{ $index + 1 }}</legend>
                                <label>Nombre<input name="levels[{{ $index }}][name]" maxlength="100" value="{{ $level['name'] ?? old('name', 'Insignia') }}" required></label>
                                <label>Umbral<input name="levels[{{ $index }}][threshold]" type="number" min="1" value="{{ $level['threshold'] }}" required></label>
                                <label>Color<input name="levels[{{ $index }}][color]" type="text" pattern="#[0-9a-fA-F]{6}" maxlength="7" value="{{ $level['color'] }}" required></label>
                                <label>Leyenda<textarea name="levels[{{ $index }}][legend]" rows="5" maxlength="1000" required>{{ $level['legend'] }}</textarea></label>
                                <label>Icono SVG personalizado<textarea name="levels[{{ $index }}][icon_svg]" rows="6" maxlength="100000" placeholder="Opcional; si queda vacío usa el icono predeterminado"></textarea></label>
                                <label>Archivo WebP personalizado<input name="levels[{{ $index }}][icon_file]" type="file" accept=".svg,.webp,image/svg+xml,image/webp"></label>
                                <button type="button" class="button-secondary" data-badge-level-remove>Quitar nivel</button>
                            </fieldset>
                        @endforeach
                    </div>
                </div>
                <div>
                     <label for="badge-icon-file">Archivo SVG o WebP animado</label>
                     <input id="badge-icon-file" name="icon_file" type="file" accept=".svg,.webp,image/svg+xml,image/webp">
                     <small>Opcional. SVG o WebP animado, máximo 1 MB.</small>
                </div>
                <div>
                    <label for="badge-icon-svg">Código SVG</label>
                    <textarea id="badge-icon-svg" name="icon_svg" rows="8" maxlength="100000" placeholder="<svg viewBox=&quot;0 0 24 24&quot;>...</svg>">{{ old('icon_svg') }}</textarea>
                     <small>Opcional. Si subes un archivo y pegas código, se usará el archivo. El SVG debe ser autocontenido y sin scripts.</small>
                </div>
                <button class="primary" type="submit">Guardar insignia</button>
            </form>
        </section>
        <section class="badge-editor-preview-panel">
            <h2>Vista previa de la familia ({{ count(old('levels', [['threshold' => 1]])) }})</h2>
            <div class="badge-editor-preview-list">
                @foreach(old('levels', [['name' => 'Insignia', 'color' => '#0757b5', 'legend' => 'Leyenda de la insignia']]) as $level)
                    <div class="badge-editor-modal-preview" data-badge-preview-card style="--badge-color: {{ $level['color'] ?? '#0757b5' }}">
                        <div class="badge-dialog-content">
                            <h2>{{ $level['name'] ?? 'Insignia' }}</h2>
                            <span class="badge-dialog-icon"></span>
                            <p>{{ $level['legend'] ?? 'Leyenda de la insignia' }}</p>
                            <small class="muted">Preview del nivel</small>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</x-admin-layout>
