@props(['document' => null, 'postId' => null, 'answerId' => null, 'field' => 'document', 'bind' => null])
@php($previousDocument = old($field))
<div class="editor" data-editor data-preview="{{ route('editor.preview') }}" data-upload="{{ route('media.store') }}" @if($postId) data-post="{{ $postId }}" @endif @if($answerId) data-answer="{{ $answerId }}" @endif>
    <div class="editor-toolbar" role="group" aria-label="Herramientas del editor">
        <div class="editor-table-picker" data-table-picker>
            <button type="button" class="editor-table-picker-toggle" data-command="insertTable" title="Insertar tabla" aria-label="Insertar tabla" aria-haspopup="grid" aria-expanded="false">
                <x-ui-icon name="insertTable" />
                <span>Tabla</span>
            </button>
            <div class="editor-table-picker-panel" data-table-picker-panel hidden>
                <div class="editor-table-picker-grid" data-table-picker-grid role="grid" aria-label="Elige el tamaño de la tabla"></div>
                <p data-table-picker-size role="status" aria-live="polite">Elige filas y columnas</p>
            </div>
        </div>
        @foreach([
            'Texto' => ['paragraph' => 'Párrafo', 'heading' => 'Encabezado', 'bold' => 'Negrita', 'italic' => 'Cursiva', 'highlight' => 'Resaltar', 'align-left' => 'Alinear a la izquierda', 'align-center' => 'Centrar', 'align-right' => 'Alinear a la derecha'],
            'Estructura' => ['bulletList' => 'Viñetas', 'orderedList' => 'Numeración', 'link' => 'Enlace', 'blockquote' => 'Cita'],
            'Código' => ['code' => 'Código en línea', 'codeBlock' => 'Bloque de código'],
            'Edición' => ['image' => 'Insertar imagen', 'undo' => 'Deshacer', 'redo' => 'Rehacer'],
        ] as $group => $commands)
            <div class="editor-tools" role="group" aria-label="{{ $group }}">
                @foreach($commands as $command => $label)
                    <button type="button" data-command="{{ $command }}" title="{{ $label }}" aria-label="{{ $label }}">
                        <x-ui-icon :name="$command" />
                        @if($command === 'image') Imagen @endif
                    </button>
                @endforeach
            </div>
        @endforeach
        <button type="button" class="editor-preview-button" data-command="preview" aria-pressed="false">
            <x-ui-icon name="preview" />
            <span data-preview-label>Vista previa</span>
        </button>
        <input type="file" data-image-input hidden accept="image/jpeg,image/png,image/webp" multiple>
    </div>
    <template data-code-language-options>
        @foreach(\App\Support\RichDocument::LANGUAGES as $key => $label)
            <option value="{{ $key }}">{{ $label }}</option>
        @endforeach
    </template>
    <div class="rich-text editor-surface" data-editor-surface></div>
    <div class="rich-text editor-preview" data-editor-preview hidden></div>
    <p class="editor-feedback muted" data-editor-feedback role="status" aria-live="polite"></p>
    <textarea name="{{ $field }}" data-editor-value hidden @if($bind) wire:model="{{ $bind }}" @endif>{{ is_string($previousDocument) ? $previousDocument : ($document === null ? '' : json_encode($document, JSON_UNESCAPED_UNICODE)) }}</textarea>
    <noscript><p>Activa JavaScript para editar con el formato de Red404.</p></noscript>
</div>
