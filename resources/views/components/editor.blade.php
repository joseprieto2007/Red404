@props(['document' => null, 'postId' => null, 'answerId' => null, 'field' => 'document'])
@php($previousDocument = old($field))
<div class="editor" data-editor data-preview="{{ route('editor.preview') }}" data-upload="{{ route('media.store') }}" @if($postId) data-post="{{ $postId }}" @endif @if($answerId) data-answer="{{ $answerId }}" @endif>
    <div class="editor-toolbar" role="group" aria-label="Formato del contenido">
        <button type="button" data-command="paragraph">Párrafo</button>
        <button type="button" data-command="heading">Encabezado</button>
        <button type="button" data-command="bold" title="Ctrl+B"><strong>Negrita</strong></button>
        <button type="button" data-command="italic" title="Ctrl+I"><em>Cursiva</em></button>
        <button type="button" data-command="bulletList">Viñetas</button>
        <button type="button" data-command="orderedList">Numeración</button>
        <button type="button" data-command="link">Enlace</button>
        <button type="button" data-command="blockquote">Cita</button>
        <button type="button" data-command="code">Código en línea</button>
        <button type="button" data-command="codeBlock">Bloque de código</button>
        <label class="sr-only" for="{{ $field }}-language">Lenguaje del bloque</label>
        <select id="{{ $field }}-language" data-language>
            @foreach(\App\Support\RichDocument::LANGUAGES as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
        <button type="button" data-command="highlight">Resaltar</button>
        <button type="button" data-command="image">Insertar imagen</button>
        <input type="file" data-image-input hidden accept="image/jpeg,image/png,image/webp" multiple>
        <button type="button" data-command="undo">Deshacer</button>
        <button type="button" data-command="redo">Rehacer</button>
        <button type="button" data-command="preview" aria-pressed="false">Vista previa</button>
    </div>
    <div class="rich-text editor-surface" data-editor-surface></div>
    <div class="rich-text editor-preview" data-editor-preview hidden></div>
    <p class="editor-feedback muted" data-editor-feedback role="status" aria-live="polite"></p>
    <textarea name="document" data-editor-value hidden>{{ is_string($previousDocument) ? $previousDocument : ($document === null ? '' : json_encode($document, JSON_UNESCAPED_UNICODE)) }}</textarea>
    <noscript><p>Activa JavaScript para editar con el formato de Red404.</p></noscript>
</div>
