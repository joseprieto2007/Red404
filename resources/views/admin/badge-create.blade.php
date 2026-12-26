<x-admin-layout title="Crear insignia">
    <div class="reading">
        <section class="section-rule">
            <h2>Nueva insignia</h2>
            <form method="post" action="{{ route('admin.badges.store') }}" class="form-stack" enctype="multipart/form-data">
                @csrf
                <div><label for="badge-name">Nombre</label><input id="badge-name" name="name" value="{{ old('name') }}" maxlength="100" required></div>
                <div><label for="badge-description">Descripción</label><textarea id="badge-description" name="description" rows="3" maxlength="1000" required>{{ old('description') }}</textarea></div>
                <div><label for="badge-color">Color</label><input id="badge-color" name="color" type="color" value="{{ old('color', '#0757b5') }}" required></div>
                <div>
                    <label for="badge-icon-file">Archivo SVG</label>
                    <input id="badge-icon-file" name="icon_file" type="file" accept=".svg,image/svg+xml">
                    <small>Opcional. Máximo 1 MB.</small>
                </div>
                <div>
                    <label for="badge-icon-svg">Código SVG</label>
                    <textarea id="badge-icon-svg" name="icon_svg" rows="8" maxlength="100000" placeholder="<svg viewBox=&quot;0 0 24 24&quot;>...</svg>">{{ old('icon_svg') }}</textarea>
                    <small>Opcional. Si subes un archivo y pegas código, se usará el archivo. El SVG debe ser autocontenido y sin scripts.</small>
                </div>
                <div class="badge-editor-preview" aria-live="polite">
                    <strong>Vista previa</strong>
                    <span id="badge-preview-icon" class="badge-icon" style="--badge-color: {{ old('color', '#0757b5') }}"></span>
                    <span id="badge-preview-empty" class="muted">Agrega un archivo o código SVG para previsualizarlo.</span>
                </div>
                <button class="primary" type="submit">Guardar insignia</button>
            </form>
        </section>
    </div>
</x-admin-layout>
