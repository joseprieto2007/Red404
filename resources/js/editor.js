import { Editor, Extension } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import Highlight from '@tiptap/extension-highlight';
import { Plugin, PluginKey } from '@tiptap/pm/state';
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

const localImages = Image.extend({
    parseHTML() {
        return [{ tag: 'img[src^="/media/"]' }];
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
