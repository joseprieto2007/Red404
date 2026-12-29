import { Editor, Extension } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import Highlight from '@tiptap/extension-highlight';
import { NodeSelection, Plugin, PluginKey } from '@tiptap/pm/state';
import { highlightCode, openPrompt } from './rich-text.js';

const uploadKey = new PluginKey('red404-upload');
const uploadPosition = Extension.create({
    name: 'uploadPosition',
    addProseMirrorPlugins() {
        return [new Plugin({
            key: uploadKey,
            state: {
                init: () => null,
                apply(transaction, position) {
                    const next = transaction.getMeta(uploadKey);
                    if (next !== undefined) return next;
                    return position === null ? null : transaction.mapping.map(position, 1);
                },
            },
        })];
    },
});

const imageSizes = [
    ['small', 'Pequeña'],
    ['medium', 'Mediana'],
    ['large', 'Grande'],
    ['full', 'Completa'],
];
const imageFloats = [
    [null, 'Centrada'],
    ['left', 'Izquierda'],
    ['right', 'Derecha'],
];

const sizeClasses = imageSizes.map(([value]) => `img-${value}`);
const floatClasses = imageFloats.filter(([value]) => value !== null).map(([value]) => `img-${value}`);

function moveImage(editor, position, direction) {
    if (typeof position !== 'number') return false;
    const { state } = editor;
    const node = state.doc.nodeAt(position);
    if (!node) return false;
    const $position = state.doc.resolve(position);
    const parent = $position.parent;
    let index = -1;
    let offset = $position.start();
    for (let i = 0; i < parent.childCount; i++) {
        if (offset === position) { index = i; break; }
        offset += parent.child(i).nodeSize;
    }
    if (index === -1 || index + direction < 0 || index + direction >= parent.childCount) return false;
    const from = position;
    const to = position + node.nodeSize;
    const neighbour = direction < 0 ? parent.child(index - 1) : parent.child(index + 1);
    const insertAt = direction < 0 ? from - neighbour.nodeSize : from + neighbour.nodeSize;
    const transaction = state.tr.delete(from, to).insert(insertAt, node);
    transaction.setSelection(NodeSelection.create(transaction.doc, insertAt));
    editor.view.dispatch(transaction);
    editor.view.focus();
    return true;
}

function imageNodeView() {
    return ({ node, getPos, editor: instance }) => {
        const figure = document.createElement('figure');
        figure.className = 'editor-image';
        figure.contentEditable = 'false';

        const image = document.createElement('img');
        figure.append(image);

        const tools = document.createElement('div');
        tools.className = 'editor-image-tools';
        tools.setAttribute('role', 'toolbar');
        tools.setAttribute('aria-label', 'Opciones de la imagen');
        tools.addEventListener('mousedown', (event) => event.preventDefault());
        figure.append(tools);

        const controls = [];
        const addControl = (label, hint, isActive, press) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.title = hint;
            button.setAttribute('aria-label', hint);
            button.addEventListener('click', press);
            tools.append(button);
            controls.push({ button, isActive });
        };
        const addSeparator = () => {
            const separator = document.createElement('span');
            separator.className = 'editor-image-tools-sep';
            separator.setAttribute('aria-hidden', 'true');
            tools.append(separator);
        };
        const selectImage = (attributes) => {
            const position = getPos();
            if (typeof position !== 'number') return;
            instance.chain().focus().setNodeSelection(position).updateAttributes('image', attributes).run();
        };

        imageSizes.forEach(([value, label]) => {
            addControl(label, `Tamaño ${label.toLowerCase()}`, () => (node.attrs.size ?? 'medium') === value, () => selectImage({ size: value }));
        });
        addSeparator();
        imageFloats.forEach(([value, label]) => {
            addControl(label, `Imagen ${value === null ? 'centrada' : `a la ${label.toLowerCase()}`}`, () => (node.attrs.float ?? null) === value, () => selectImage({ float: value }));
        });
        addSeparator();
        addControl('↑', 'Mover la imagen una posición hacia arriba', null, () => moveImage(instance, getPos(), -1));
        addControl('↓', 'Mover la imagen una posición hacia abajo', null, () => moveImage(instance, getPos(), 1));

        const render = () => {
            if (image.getAttribute('src') !== node.attrs.src) image.src = node.attrs.src;
            image.alt = node.attrs.alt || '';
            figure.classList.remove(...sizeClasses, ...floatClasses);
            if (node.attrs.size) figure.classList.add(`img-${node.attrs.size}`);
            if (node.attrs.float) figure.classList.add(`img-${node.attrs.float}`);
            controls.forEach(({ button, isActive }) => {
                if (isActive) button.setAttribute('aria-pressed', String(isActive()));
            });
        };
        render();

        return {
            dom: figure,
            update: (updatedNode) => {
                if (updatedNode.type !== node.type) return false;
                node = updatedNode;
                render();
                return true;
            },
            selectNode: () => figure.classList.add('is-active'),
            deselectNode: () => figure.classList.remove('is-active'),
            stopEvent: (event) => tools.contains(event.target),
            ignoreMutation: () => true,
        };
    };
}

const localImages = Image.extend({
    parseHTML() {
        return [{ tag: 'img[src^="/media/"]' }];
    },
    addAttributes() {
        return {
            src: { default: null },
            alt: { default: null },
            title: { default: null },
            width: { default: null },
            height: { default: null },
            size: {
                default: null,
                parseHTML: (element) => imageSizes.find(([value]) => element.classList.contains(`img-${value}`))?.[0] ?? null,
                renderHTML: (attributes) => (attributes.size ? { class: `img-${attributes.size}` } : {}),
            },
            float: {
                default: null,
                parseHTML: (element) => {
                    if (element.classList.contains('img-left')) return 'left';
                    return element.classList.contains('img-right') ? 'right' : null;
                },
                renderHTML: (attributes) => (attributes.float ? { class: `img-${attributes.float}` } : {}),
            },
        };
    },
    addNodeView() {
        return imageNodeView();
    },
    addKeyboardShortcuts() {
        const move = (direction) => ({ editor }) => {
            const { selection } = editor.state;
            if (selection.node?.type.name !== 'image') return false;
            return moveImage(editor, selection.from, direction);
        };

        return {
            'Alt-ArrowUp': move(-1),
            'Alt-ArrowDown': move(1),
        };
    },
});

const textAlign = Extension.create({
    name: 'textAlign',
    addGlobalAttributes() {
        return [{
            types: ['paragraph', 'heading', 'blockquote'],
            attributes: {
                textAlign: {
                    default: null,
                    parseHTML: (element) => element.style.textAlign || null,
                    renderHTML: (attributes) => attributes.textAlign
                        ? { style: `text-align: ${attributes.textAlign}` }
                        : {},
                },
            },
        }];
    },
    addCommands() {
        return {
            setTextAlign: (alignment) => ({ commands }) => {
                if (!['left', 'center', 'right'].includes(alignment)) return false;
                return commands.updateAttributes('paragraph', { textAlign: alignment })
                    || commands.updateAttributes('heading', { textAlign: alignment })
                    || commands.updateAttributes('blockquote', { textAlign: alignment });
            },
        };
    },
});

const csrf = document.querySelector('meta[name="csrf-token"]').content;
const imageTypes = ['image/jpeg', 'image/png', 'image/webp'];

function uploadImage(url, file, onProgress) {
    return new Promise((resolve, reject) => {
        const request = new XMLHttpRequest();
        request.open('POST', url);
        request.responseType = 'json';
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-CSRF-TOKEN', csrf);
        request.upload.addEventListener('progress', (event) => {
            if (event.lengthComputable) onProgress(Math.round(event.loaded / event.total * 100));
        });
        request.addEventListener('load', () => {
            if (request.status === 201 && request.response?.src) resolve(request.response.src);
            else reject(new Error(request.response?.errors?.image?.[0] || 'No se pudo subir la imagen.'));
        });
        request.addEventListener('error', () => reject(new Error('No hay conexión para subir la imagen.')));
        const body = new FormData();
        body.append('image', file);
        request.send(body);
    });
}

function activateEditor(root) {
    if (root.dataset.editorReady === 'true') return;
    root.dataset.editorReady = 'true';

    const form = root.closest('form');
    const source = root.querySelector('[data-editor-value]');
    const surface = root.querySelector('[data-editor-surface]');
    const preview = root.querySelector('[data-editor-preview]');
    const feedback = root.querySelector('[data-editor-feedback]');
    const picker = root.querySelector('[data-image-input]');
    const language = root.querySelector('[data-language]');
    const buttons = [...root.querySelectorAll('[data-command]')];
    let pending = false;
    let drawingPreview = false;
    let document;

    try {
        document = source.value ? JSON.parse(source.value) : undefined;
    } catch {
        feedback.textContent = 'El contenido anterior no se pudo abrir.';
    }

    const editor = new Editor({
        element: surface,
        content: document,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3, 4] },
                link: { openOnClick: false, autolink: false, linkOnPaste: false },
            }),
            localImages, Highlight, uploadPosition, textAlign,
        ],
        editorProps: {
            attributes: { role: 'textbox', 'aria-label': 'Contenido de la publicación', 'aria-multiline': 'true' },
            handlePaste(view, event) {
                const files = [...(event.clipboardData?.files || [])];
                if (!files.length) return false;
                insertImages(files, view.state.selection.from);
                return true;
            },
            handleDrop(view, event, _slice, moved) {
                const files = [...(event.dataTransfer?.files || [])];
                if (moved || !files.length) return false;
                const position = view.posAtCoords({ left: event.clientX, top: event.clientY });
                const paragraph = event.target instanceof Element ? event.target.closest('p') : null;
                let at = position?.pos ?? view.state.selection.from;
                if (paragraph && view.dom.contains(paragraph)) {
                    const start = view.posAtDOM(paragraph, 0);
                    const node = view.state.doc.resolve(start).parent;
                    if (node.isTextblock && node.childCount === 0) at = start;
                }
                insertImages(files, at);
                return true;
            },
        },
        onTransaction: ({ editor: instance, transaction }) => synchronise(instance, transaction.docChanged),
    });

    function synchronise(instance, contentChanged = true) {
        if (contentChanged) {
            const value = JSON.stringify(instance.getJSON());
            if (source.value !== value) {
                source.value = value;
                source.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
        for (const button of buttons) {
            const { command } = button.dataset;
            if (['undo', 'redo'].includes(command)) {
                button.disabled = !preview.hidden || !instance.can()[command]();
            } else if (['paragraph', 'heading', 'bold', 'italic', 'bulletList', 'orderedList', 'link', 'blockquote', 'code', 'codeBlock', 'highlight'].includes(command)) {
                button.setAttribute('aria-pressed', String(instance.isActive(command)));
            } else if (command.startsWith('align-')) {
                button.setAttribute('aria-pressed', String(instance.getAttributes('paragraph').textAlign === command.slice(6)
                    || instance.getAttributes('heading').textAlign === command.slice(6)
                    || instance.getAttributes('blockquote').textAlign === command.slice(6)));
            }
            if (command !== 'preview') button.disabled ||= !preview.hidden;
        }
        language.disabled = !preview.hidden;
        const currentLanguage = instance.getAttributes('codeBlock').language;
        if (currentLanguage) language.value = currentLanguage;
    }

    async function insertImages(files, position) {
        if (pending || !preview.hidden) return;
        let existing = 0;
        editor.state.doc.descendants((node) => {
            if (node.type.name === 'image') existing++;
        });
        if (existing + files.length > 10) {
            feedback.textContent = 'Puedes insertar hasta 10 imágenes.';
            return;
        }
        if (files.some((file) => !imageTypes.includes(file.type) || file.size > 5 * 1024 * 1024)) {
            feedback.textContent = 'Elige imágenes JPEG, PNG o WebP de hasta 5 MB.';
            return;
        }

        pending = true;
        root.setAttribute('aria-busy', 'true');
        const submitters = [...form.querySelectorAll('[type="submit"]:not(:disabled)')];
        submitters.forEach((button) => { button.disabled = true; });
        editor.view.dispatch(editor.state.tr.setMeta(uploadKey, position));
        try {
            for (const file of files) {
                const alt = await openPrompt('Describe la imagen (deja vacío si es decorativa):');
                if (alt === null) continue;
                const src = await uploadImage(root.dataset.upload, file, (progress) => {
                    feedback.textContent = `Subiendo imagen: ${progress} %`;
                });
                const at = uploadKey.getState(editor.state);
                editor.chain().focus().insertContentAt(at, { type: 'image', attrs: { src, alt: alt.slice(0, 255) } }).run();
            }
            feedback.textContent = 'Carga de imágenes completada.';
        } catch (error) {
            feedback.textContent = error.message;
        } finally {
            pending = false;
            root.removeAttribute('aria-busy');
            editor.view.dispatch(editor.state.tr.setMeta(uploadKey, null));
            submitters.forEach((button) => { button.disabled = false; });
        }
    }

    async function togglePreview(button) {
        const label = button.querySelector('[data-preview-label]');
        if (!preview.hidden) {
            preview.hidden = true;
            surface.hidden = false;
            buttons.forEach((item) => { item.disabled = false; });
            button.setAttribute('aria-pressed', 'false');
            label.textContent = 'Vista previa';
            editor.commands.focus();
            synchronise(editor);
            return;
        }
        if (drawingPreview || pending) {
            feedback.textContent = 'Espera a que termine la operación.';
            return;
        }
        drawingPreview = true;
        try {
            const response = await fetch(root.dataset.preview, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ document: source.value, post_id: root.dataset.post, answer_id: root.dataset.answer }),
            });
            const body = await response.json();
            if (!response.ok) throw new Error(body.errors?.document?.[0] || 'No se pudo mostrar la vista previa.');
            preview.innerHTML = body.html;
            preview.hidden = false;
            surface.hidden = true;
            button.setAttribute('aria-pressed', 'true');
            label.textContent = 'Volver a editar';
            feedback.textContent = 'Vista previa del contenido.';
            synchronise(editor);
            await highlightCode(preview);
        } catch (error) {
            feedback.textContent = error.message;
        } finally {
            drawingPreview = false;
        }
    }

    const commands = {
        paragraph: (chain) => chain.setParagraph(),
        heading: (chain) => chain.toggleHeading({ level: 2 }),
        bold: (chain) => chain.toggleBold(),
        italic: (chain) => chain.toggleItalic(),
        bulletList: (chain) => chain.toggleBulletList(),
        orderedList: (chain) => chain.toggleOrderedList(),
        blockquote: (chain) => chain.toggleBlockquote(),
        code: (chain) => chain.toggleCode(),
        codeBlock: (chain) => chain.toggleCodeBlock({ language: language.value }),
        highlight: (chain) => chain.toggleHighlight(),
        'align-left': (chain) => chain.setTextAlign('left'),
        'align-center': (chain) => chain.setTextAlign('center'),
        'align-right': (chain) => chain.setTextAlign('right'),
        undo: (chain) => chain.undo(),
        redo: (chain) => chain.redo(),
    };

    buttons.forEach((button) => {
        button.addEventListener('click', async () => {
            const { command } = button.dataset;
            if (command === 'preview') return togglePreview(button);
            if (command === 'image') return picker.click();
            const chain = editor.chain().focus();
            if (command === 'link') {
                const href = await openPrompt('Enlace (https:// o http://); deja vacío para quitarlo:', editor.getAttributes('link').href || '');
                if (href === null) return;
                if (!href) return chain.extendMarkRange('link').unsetLink().run();
                if (!/^https?:\/\//i.test(href)) {
                    feedback.textContent = 'El enlace debe empezar por https:// o http://.';
                    return;
                }
                chain.extendMarkRange('link').setLink({ href }).run();
                return;
            }
            commands[command](chain).run();
        });
    });

    picker.addEventListener('change', () => {
        insertImages([...picker.files], editor.state.selection.from);
        picker.value = '';
    });
    language.addEventListener('change', () => {
        if (editor.isActive('codeBlock')) editor.chain().focus().updateAttributes('codeBlock', { language: language.value }).run();
    });
    form.addEventListener('submit', (event) => {
        if (pending) event.preventDefault();
        synchronise(editor);
    });
    synchronise(editor);
}

document.querySelectorAll('[data-editor]').forEach(activateEditor);

new MutationObserver((mutations) => {
    for (const mutation of mutations) {
        for (const node of mutation.addedNodes) {
            if (!(node instanceof Element)) continue;
            if (node.matches('[data-editor]')) activateEditor(node);
            node.querySelectorAll('[data-editor]').forEach(activateEditor);
        }
    }
}).observe(document.body, { childList: true, subtree: true });
