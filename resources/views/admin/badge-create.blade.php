<x-admin-layout title="Crear insignia">
    <div class="badge-editor-layout">
        <section class="section-rule">
            <h2>Nueva insignia</h2>
            <form method="post" action="{{ route('admin.badges.store') }}" class="form-stack" enctype="multipart/form-data">
                @csrf
                <div><label for="badge-name">Nombre</label><input id="badge-name" name="name" value="{{ old('name') }}" maxlength="100" required></div>
                <div><label for="badge-description">Descripción</label><textarea id="badge-description" name="description" rows="3" maxlength="1000" required>{{ old('description') }}</textarea></div>
                <div><label for="badge-color">Color hexadecimal</label><input id="badge-color" name="color" type="text" inputmode="text" pattern="#[0-9a-fA-F]{6}" maxlength="7" placeholder="#0757B5" value="{{ old('color', '#0757b5') }}" required></div>
                <div>
                    <label for="badge-rule-type">Regla de asignación</label>
                    <select id="badge-rule-type" name="rule_type" required>
                        @foreach(\App\Models\Badge::RULE_TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(old('rule_type', 'manual') === $key) @disabled(! in_array($key, ['manual', 'role'], true))>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <span>Roles requeridos</span>
                    <div class="badge-rule-options">
                        @foreach($roles as $key => $label)
                            <label><input type="checkbox" name="rule_values[]" value="{{ $key }}" @checked(in_array($key, old('rule_values', []), true))> {{ $label }}</label>
                        @endforeach
                    </div>
                    <small>Solo se usan cuando la regla es “Por rol”. Puedes seleccionar varios.</small>
                </div>
                <div>
                     <label for="badge-icon-file">Archivo SVG o WebP animado</label>
                     <input id="badge-icon-file" name="icon_file" type="file" accept=".svg,.webp,image/svg+xml,image/webp">
                     <small>Opcional. SVG o WebP animado, máximo 512 KB.</small>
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
            <h2>Vista previa de la modal</h2>
            <div class="badge-editor-modal-preview" style="--badge-color: {{ old('color', '#0757b5') }}">
                <div class="badge-dialog-content">
                    <h2 id="badge-preview-title">{{ old('name', 'Nombre de la insignia') }}</h2>
                    <span id="badge-preview-icon" class="badge-dialog-icon"></span>
                    <span id="badge-preview-empty" class="muted">Agrega un archivo o código SVG.</span>
                    <p id="badge-preview-description">{{ old('description', 'Descripción de la insignia') }}</p>
                    <small class="muted">Asignada a este perfil el {{ now()->format('d/m/Y') }}</small>
                </div>
            </div>
        </section>
    </div>
</x-admin-layout>
