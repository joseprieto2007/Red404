<x-admin-layout :title="'Gestionar '.$badge->name">
    <div class="reading">
        <section class="section-rule">
            <h2>Editar insignia</h2>
            <form method="post" action="{{ route('admin.badges.update', $badge) }}" class="form-stack" enctype="multipart/form-data">
                @csrf @method('PATCH')
                <div><label for="badge-name">Nombre</label><input id="badge-name" name="name" value="{{ old('name', $badge->name) }}" maxlength="100" required></div>
                <div><label for="badge-description">Descripción</label><textarea id="badge-description" name="description" rows="3" maxlength="1000" required>{{ old('description', $badge->description) }}</textarea></div>
                <div><label for="badge-color">Color hexadecimal del borde de la modal</label><input id="badge-color" name="color" type="text" inputmode="text" pattern="#[0-9a-fA-F]{6}" maxlength="7" placeholder="#0757B5" value="{{ old('color', $badge->color) }}" required></div>
                <div>
                    <label for="badge-icon-file">Reemplazar archivo SVG</label>
                    <input id="badge-icon-file" name="icon_file" type="file" accept=".svg,image/svg+xml">
                </div>
                <div>
                    <label for="badge-icon-svg">Reemplazar código SVG</label>
                    <textarea id="badge-icon-svg" name="icon_svg" rows="8" maxlength="100000" placeholder="Deja vacío para conservar el actual">{{ old('icon_svg') }}</textarea>
                </div>
                <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $badge->is_active))> Disponible para nuevas asignaciones</label>
                <button class="primary" type="submit">Guardar cambios</button>
            </form>
        </section>
    </div>
</x-admin-layout>
