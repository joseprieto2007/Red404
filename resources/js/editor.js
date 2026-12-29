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
const floatValues = ['left', 'right', 'behind', 'front'];

const sizeClasses = imageSizes.map(([value]) => `img-${value}`);
const floatClasses = floatValues.map((value) => `img-${value}`);
const pixelArtLimit = 64;

const icon = (paths) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths}</svg>`;

const imageLayouts = [
    {
        value: null,
        label: 'Arriba y abajo',
        hint: 'El texto queda arriba y abajo de la imagen.',
        icon: '<rect x="6" y="8" width="12" height="8" rx="1"/><path d="M4 4h16M4 20h16"/>',
    },
    {
        value: 'left',
        label: 'Al lado, texto a la derecha',
        hint: 'La imagen queda a la izquierda y el texto la rodea.',
        icon: '<rect x="3" y="6" width="8" height="12" rx="1"/><path d="M14 7h7M14 11h7M14 15h7M14 19h5"/>',
    },
    {
        value: 'right',
        label: 'Al lado, texto a la izquierda',
        hint: 'La imagen queda a la derecha y el texto la rodea.',
        icon: '<rect x="13" y="6" width="8" height="12" rx="1"/><path d="M3 7h7M3 11h7M3 15h7M5 19h6"/>',
    },
    {
        value: 'behind',
        label: 'Detrás del texto',
        hint: 'El texto se muestra sobre la imagen.',
        icon: '<rect x="6" y="5" width="12" height="14" rx="1" stroke-dasharray="2 2"/><path d="M3 9h18M3 13h18M3 17h12"/>',
    },
    {
        value: 'front',
        label: 'Delante del texto',
        hint: 'La imagen se muestra sobre el texto.',
        icon: '<rect x="6" y="5" width="12" height="14" rx="1"/><path d="M3 9h3M18 9h3M3 13h3M18 13h3M3 17h3M18 17h3"/>',
    },
];

function measureImage(file) {
    return new Promise((resolve) => {
        const url = URL.createObjectURL(file);
        const image = document.createElement('img');
        image.addEventListener('load', () => {
            resolve({ width: image.naturalWidth, height: image.naturalHeight });
            URL.revokeObjectURL(url);
        });
        image.addEventListener('error', () => {
            resolve(null);
            URL.revokeObjectURL(url);
        });
        image.src = url;
    });
}

function isPixelArt(image) {
    return image.naturalWidth > 0 && image.naturalWidth <= pixelArtLimit && image.naturalHeight <= pixelArtLimit;
}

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

        const layoutButton = document.createElement('button');
        layoutButton.type = 'button';
        layoutButton.className = 'editor-image-layout';
        layoutButton.title = 'Ajuste del texto';
        layoutButton.setAttribute('aria-label', 'Ajuste del texto');
        layoutButton.setAttribute('aria-haspopup', 'menu');
        layoutButton.setAttribute('aria-expanded', 'false');
        layoutButton.innerHTML = icon('<path d="M4 5h16M4 19h16M4 12h4m8 0h4"/><rect x="9" y="8" width="6" height="8" rx="1"/>');
        figure.append(layoutButton);

        const menu = document.createElement('div');
        menu.className = 'editor-image-menu';
        menu.setAttribute('role', 'menu');
        menu.setAttribute('aria-label', 'Ajuste del texto');
        figure.append(menu);

        const heading = document.createElement('span');
        heading.className = 'editor-image-menu-heading';
        heading.textContent = 'Ajuste del texto';
        menu.append(heading);

        const selectImage = (attributes) => {
            const position = getPos();
            if (typeof position !== 'number') return;
            instance.chain().focus().setNodeSelection(position).updateAttributes('image', attributes).run();
        };
        const updateScale = (value) => {
            const position = getPos();
            if (typeof position !== 'number') return;
            const { state, view } = instance;
            view.dispatch(state.tr.setNodeMarkup(position, undefined, { ...node.attrs, scale: value, size: null }));
        };

        const layoutButtons = imageLayouts.map((layout) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('role', 'menuitemradio');
            button.title = layout.hint;
            button.innerHTML = `${icon(layout.icon)}<span>${layout.label}</span>`;
            button.addEventListener('click', () => {
                setMenuOpen(false);
                selectImage({ float: layout.value });
            });
            menu.append(button);
            return { button, value: layout.value };
        });

        const separator = document.createElement('span');
        separator.className = 'editor-image-menu-sep';
        menu.append(separator);

        const addMove = (label, direction) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('role', 'menuitem');
            button.innerHTML = `${icon(direction < 0 ? '<path d="M12 19V5m-6 6 6-6 6 6"/>' : '<path d="M12 5v14m6-6-6 6-6-6"/>')}<span>${label}</span>`;
            button.addEventListener('click', () => {
                setMenuOpen(false);
                moveImage(instance, getPos(), direction);
            });
            menu.append(button);
        };
        addMove('Mover arriba', -1);
        addMove('Mover abajo', 1);

        [layoutButton, menu].forEach((element) => {
            element.addEventListener('mousedown', (event) => event.preventDefault());
        });

        const setMenuOpen = (open) => {
            figure.classList.toggle('is-menu-open', open);
            layoutButton.setAttribute('aria-expanded', String(open));
        };
        const toggleMenu = () => setMenuOpen(!figure.classList.contains('is-menu-open'));
        layoutButton.addEventListener('click', toggleMenu);

        const onOutsidePointerDown = (event) => {
            if (event.target instanceof Node && !figure.contains(event.target)) setMenuOpen(false);
        };
        const onKeydown = (event) => {
            if (event.key === 'Escape' && figure.classList.contains('is-menu-open')) {
                setMenuOpen(false);
                layoutButton.focus();
            }
        };
        document.addEventListener('pointerdown', onOutsidePointerDown);
        document.addEventListener('keydown', onKeydown);

        const corners = ['nw', 'ne', 'sw', 'se'];
        const handles = corners.map((corner) => {
            const handle = document.createElement('span');
            handle.className = `editor-image-handle editor-image-handle-${corner}`;
            handle.dataset.handle = corner;
            handle.setAttribute('aria-hidden', 'true');
            handle.title = 'Arrastra para redimensionar';
            figure.append(handle);
            return handle;
        });

        const pixelatedImage = () => Boolean(node.attrs.pixelated) || isPixelArt(image);
        const maxWidthFor = () => {
            const width = node.attrs.width;
            return pixelatedImage() || !Number.isFinite(width) ? '100%' : `min(100%, ${width}px)`;
        };
        const previewScale = (value) => {
            figure.style.width = `${value}%`;
            figure.style.maxWidth = maxWidthFor();
        };

        const render = () => {
            if (image.getAttribute('src') !== node.attrs.src) image.src = node.attrs.src;
            image.alt = node.attrs.alt || '';
            const scaled = Number.isFinite(node.attrs.scale);
            const pixelated = pixelatedImage();
            figure.classList.remove(...sizeClasses, ...floatClasses);
            if (!scaled && node.attrs.size) figure.classList.add(`img-${node.attrs.size}`);
            if (node.attrs.float) figure.classList.add(`img-${node.attrs.float}`);
            if (scaled) {
                previewScale(node.attrs.scale);
            } else {
                figure.style.width = '';
                figure.style.maxWidth = '';
                if (figure.getAttribute('style') === '') figure.removeAttribute('style');
            }
            figure.classList.toggle('img-pixelated', pixelated);
            image.classList.toggle('img-pixelated', pixelated);
            layoutButtons.forEach(({ button, value }) => {
                button.setAttribute('aria-checked', String((node.attrs.float ?? null) === value));
            });
        };
        image.addEventListener('load', render);
        render();

        let resizing = null;
        const startResize = (event) => {
            if (event.button !== 0 || !(event.currentTarget instanceof HTMLElement)) return;
            const corner = event.currentTarget.dataset.handle;
            if (!corner) return;
            event.preventDefault();
            event.stopPropagation();
            const container = figure.parentElement;
            if (!container) return;
            const styles = getComputedStyle(container);
            const containerWidth = container.clientWidth - parseFloat(styles.paddingLeft || '0') - parseFloat(styles.paddingRight || '0');
            const rect = figure.getBoundingClientRect();
            if (containerWidth <= 0 || rect.width <= 0) return;
            const pixelated = pixelatedImage();
            const naturalWidth = Number.isFinite(node.attrs.width) && node.attrs.width > 0 ? node.attrs.width : image.naturalWidth;
            const capWidth = pixelated || !naturalWidth ? containerWidth : Math.min(containerWidth, naturalWidth);
            const float = node.attrs.float ?? null;
            const factor = float === 'left' || float === 'right' ? 1 : 2;
            resizing = {
                pointer: event.pointerId,
                handle: event.currentTarget,
                startX: event.clientX,
                startWidth: rect.width,
                containerWidth,
                capWidth,
                minWidth: containerWidth * 0.01,
                deltaFactor: (corner.endsWith('e') ? 1 : -1) * factor,
                scale: Math.min(100, Math.max(1, Math.round(rect.width / containerWidth * 100))),
                moved: false,
            };
            document.body.classList.add('editor-resizing');
            document.body.style.setProperty('--editor-resize-cursor', corner === 'nw' || corner === 'se' ? 'nwse-resize' : 'nesw-resize');
            event.currentTarget.setPointerCapture(event.pointerId);
            figure.classList.add('is-resizing');
        };
        const moveResize = (event) => {
            if (!resizing || event.pointerId !== resizing.pointer) return;
            event.preventDefault();
            const targetWidth = Math.min(
                resizing.capWidth,
                Math.max(resizing.minWidth, resizing.startWidth + (event.clientX - resizing.startX) * resizing.deltaFactor),
            );
            const scale = Math.min(100, Math.max(1, Math.round((targetWidth / resizing.containerWidth) * 100)));
            if (scale === resizing.scale) return;
            resizing.scale = scale;
            resizing.moved = true;
            previewScale(scale);
        };
        const endResize = () => {
            if (!resizing) return;
            const { handle, pointer, moved, scale } = resizing;
            resizing = null;
            figure.classList.remove('is-resizing');
            document.body.classList.remove('editor-resizing');
            document.body.style.removeProperty('--editor-resize-cursor');
            if (handle.hasPointerCapture(pointer)) handle.releasePointerCapture(pointer);
            if (moved) updateScale(scale);
            else render();
        };
        handles.forEach((handle) => {
            handle.addEventListener('pointerdown', startResize);
            handle.addEventListener('pointermove', moveResize);
            handle.addEventListener('pointerup', endResize);
            handle.addEventListener('pointercancel', endResize);
            handle.addEventListener('lostpointercapture', endResize);
        });

        return {
            dom: figure,
            update: (updatedNode) => {
                if (updatedNode.type !== node.type) return false;
                node = updatedNode;
                render();
                return true;
            },
            selectNode: () => figure.classList.add('is-active'),
            deselectNode: () => {
                figure.classList.remove('is-active');
                setMenuOpen(false);
            },
            stopEvent: (event) => layoutButton.contains(event.target) || menu.contains(event.target)
                || handles.some((handle) => handle.contains(event.target)),
            ignoreMutation: () => true,
            destroy: () => {
                image.removeEventListener('load', render);
                layoutButton.removeEventListener('click', toggleMenu);
                document.removeEventListener('pointerdown', onOutsidePointerDown);
                document.removeEventListener('keydown', onKeydown);
                handles.forEach((handle) => {
                    handle.removeEventListener('pointerdown', startResize);
                    handle.removeEventListener('pointermove', moveResize);
                    handle.removeEventListener('pointerup', endResize);
                    handle.removeEventListener('pointercancel', endResize);
                    handle.removeEventListener('lostpointercapture', endResize);
                });
                document.body.classList.remove('editor-resizing');
                document.body.style.removeProperty('--editor-resize-cursor');
            },
        };
    };
}

const localImages = Image.extend({
    parseHTML() {
        return [{ tag: 'img[src^="/media/"]' }];
    },
    addAttributes() {
        const dimension = {
            default: null,
            parseHTML: (element, name) => {
                const value = Number.parseInt(element.getAttribute(name) ?? '', 10);
                return Number.isFinite(value) ? value : null;
            },
        };

        return {
            src: { default: null },
            alt: { default: null },
            title: { default: null },
            width: {
                ...dimension,
                parseHTML: (element) => dimension.parseHTML(element, 'width'),
                renderHTML: (attributes) => (attributes.width ? { width: attributes.width } : {}),
            },
            height: {
                ...dimension,
                parseHTML: (element) => dimension.parseHTML(element, 'height'),
                renderHTML: (attributes) => (attributes.height ? { height: attributes.height } : {}),
            },
            size: {
                default: null,
                parseHTML: (element) => imageSizes.find(([value]) => element.classList.contains(`img-${value}`))?.[0] ?? null,
                renderHTML: (attributes) => (attributes.size ? { class: `img-${attributes.size}` } : {}),
            },
            float: {
                default: null,
                parseHTML: (element) => floatValues.find((value) => element.classList.contains(`img-${value}`)) ?? null,
                renderHTML: (attributes) => (attributes.float ? { class: `img-${attributes.float}` } : {}),
            },
            scale: {
                default: null,
                parseHTML: (element) => {
                    const match = /(?:^|;)\s*width:\s*(\d+)%/.exec(element.getAttribute('style') ?? '');
                    return match ? Number(match[1]) : null;
                },
                renderHTML: (attributes) => (Number.isFinite(attributes.scale) ? { style: `width: ${attributes.scale}%` } : {}),
            },
            pixelated: {
                default: null,
                parseHTML: (element) => (element.classList.contains('img-pixelated') ? true : null),
                renderHTML: (attributes) => (attributes.pixelated ? { class: 'img-pixelated' } : {}),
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
                const dimensions = await measureImage(file);
                const src = await uploadImage(root.dataset.upload, file, (progress) => {
                    feedback.textContent = `Subiendo imagen: ${progress} %`;
                });
                const at = uploadKey.getState(editor.state);
                const attrs = { src, alt: alt.slice(0, 255) };
                if (dimensions) {
                    attrs.width = dimensions.width;
                    attrs.height = dimensions.height;
                    if (dimensions.width <= pixelArtLimit && dimensions.height <= pixelArtLimit) {
                        attrs.pixelated = true;
                    }
                }
                editor.chain().focus().insertContentAt(at, { type: 'image', attrs }).run();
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
