import { Editor, Extension } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import CodeBlock from '@tiptap/extension-code-block';
import Highlight from '@tiptap/extension-highlight';
import { NodeSelection, Plugin, PluginKey, Selection } from '@tiptap/pm/state';
import { TableKit } from '@tiptap/extension-table';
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
const floatValues = ['left', 'right'];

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
                if (!['left', 'center', 'right', 'justify'].includes(alignment)) return false;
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
    root.removeAttribute('data-editor-loading');

    const form = root.closest('form');
    const source = root.querySelector('[data-editor-value]');
    const surface = root.querySelector('[data-editor-surface]');
    const preview = root.querySelector('[data-editor-preview]');
    const feedback = root.querySelector('[data-editor-feedback]');
    const picker = root.querySelector('[data-image-input]');
    const languageOptionsTemplate = root.querySelector('[data-code-language-options]');
    const buttons = [...root.querySelectorAll('[data-command]')];
    let pending = false;
    let drawingPreview = false;
    let initialContent;

    try {
        initialContent = source.value ? JSON.parse(source.value) : undefined;
    } catch {
        feedback.textContent = 'El contenido anterior no se pudo abrir.';
    }

    const availableLanguages = new Set([...languageOptionsTemplate.content.querySelectorAll('option')].map((option) => option.value));
    const codeBlockWithLanguage = CodeBlock.extend({
        addNodeView() {
            return ({ node, getPos, editor: instance }) => {
                const ownerDocument = root.ownerDocument;
                const wrapper = ownerDocument.createElement('div');
                wrapper.className = 'editor-code-block';
                const pre = ownerDocument.createElement('pre');
                pre.className = 'editor-code-block-content';
                const code = ownerDocument.createElement('code');
                pre.append(code);
                const languageSelect = ownerDocument.createElement('select');
                languageSelect.className = 'editor-code-language';
                languageSelect.setAttribute('aria-label', 'Lenguaje del bloque de código');
                languageSelect.contentEditable = 'false';
                languageSelect.append(languageOptionsTemplate.content.cloneNode(true));
                wrapper.append(pre, languageSelect);

                const renderLanguage = () => {
                    const language = availableLanguages.has(node.attrs.language) ? node.attrs.language : 'plaintext';
                    languageSelect.value = language;
                    code.className = `language-${language}`;
                };
                const updateLanguage = () => {
                    const position = getPos();
                    if (typeof position !== 'number') return;
                    const currentNode = instance.state.doc.nodeAt(position);
                    if (!currentNode || currentNode.type.name !== 'codeBlock') return;
                    instance.view.dispatch(instance.state.tr.setNodeMarkup(position, undefined, {
                        ...currentNode.attrs,
                        language: languageSelect.value,
                    }));
                };
                languageSelect.addEventListener('change', updateLanguage);
                renderLanguage();

                return {
                    dom: wrapper,
                    contentDOM: code,
                    update: (updatedNode) => {
                        if (updatedNode.type !== node.type) return false;
                        node = updatedNode;
                        renderLanguage();
                        return true;
                    },
                    stopEvent: (event) => languageSelect.contains(event.target),
                    ignoreMutation: (mutation) => languageSelect.contains(mutation.target),
                    destroy: () => languageSelect.removeEventListener('change', updateLanguage),
                };
            };
        },
    });

    const editor = new Editor({
        element: surface,
        content: initialContent,
        extensions: [
            StarterKit.configure({
                heading: { levels: [1, 2, 3, 4] },
                link: { openOnClick: false, autolink: false, linkOnPaste: false },
                codeBlock: false,
            }),
            codeBlockWithLanguage, localImages, Highlight, uploadPosition, textAlign,
            TableKit.configure({ table: { resizable: false, renderWrapper: true } }),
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
            } else if (['paragraph', 'heading', 'bold', 'italic', 'underline', 'strike', 'bulletList', 'orderedList', 'link', 'blockquote', 'code', 'codeBlock', 'highlight'].includes(command)) {
                button.setAttribute('aria-pressed', String(instance.isActive(command)));
            } else if (/^heading-[1-4]$/.test(command)) {
                button.setAttribute('aria-pressed', String(instance.isActive('heading', { level: Number(command.slice(8)) })));
            } else if (command.startsWith('align-')) {
                button.setAttribute('aria-pressed', String(instance.getAttributes('paragraph').textAlign === command.slice(6)
                    || instance.getAttributes('heading').textAlign === command.slice(6)
                    || instance.getAttributes('blockquote').textAlign === command.slice(6)));
            }
            if (!['preview', 'undo', 'redo'].includes(command)) button.disabled = !preview.hidden;
        }
        for (const button of root.querySelectorAll('[data-context-action]')) {
            const { contextAction: command } = button.dataset;
            if (['undo', 'redo'].includes(command)) {
                button.disabled = !instance.can()[command]();
            } else if (['paragraph', 'heading', 'bold', 'italic', 'underline', 'strike', 'bulletList', 'orderedList', 'link', 'blockquote', 'code', 'codeBlock', 'highlight'].includes(command)) {
                button.setAttribute('aria-pressed', String(instance.isActive(command)));
            } else if (/^heading-[1-4]$/.test(command)) {
                button.setAttribute('aria-pressed', String(instance.isActive('heading', { level: Number(command.slice(8)) })));
            } else if (command.startsWith('align-')) {
                button.setAttribute('aria-pressed', String(instance.getAttributes('paragraph').textAlign === command.slice(6)
                    || instance.getAttributes('heading').textAlign === command.slice(6)
                    || instance.getAttributes('blockquote').textAlign === command.slice(6)));
            }
        }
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
        closeContextMenu();
        closeTablePicker();
        hideInlineTableControls();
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
        'heading-1': (chain) => chain.setHeading({ level: 1 }),
        'heading-2': (chain) => chain.setHeading({ level: 2 }),
        'heading-3': (chain) => chain.setHeading({ level: 3 }),
        'heading-4': (chain) => chain.setHeading({ level: 4 }),
        bold: (chain) => chain.toggleBold(),
        italic: (chain) => chain.toggleItalic(),
        underline: (chain) => chain.toggleUnderline(),
        strike: (chain) => chain.toggleStrike(),
        bulletList: (chain) => chain.toggleBulletList(),
        orderedList: (chain) => chain.toggleOrderedList(),
        blockquote: (chain) => chain.toggleBlockquote(),
        code: (chain) => chain.toggleCode(),
        codeBlock: (chain) => chain.toggleCodeBlock({ language: 'plaintext' }),
        highlight: (chain) => chain.toggleHighlight(),
        'align-left': (chain) => chain.setTextAlign('left'),
        'align-center': (chain) => chain.setTextAlign('center'),
        'align-right': (chain) => chain.setTextAlign('right'),
        'align-justify': (chain) => chain.setTextAlign('justify'),
        undo: (chain) => chain.undo(),
        redo: (chain) => chain.redo(),
    };

    const ownerDocument = root.ownerDocument;
    const tablePicker = root.querySelector('[data-table-picker]');
    const tablePickerButton = tablePicker.querySelector('[data-command="insertTable"]');
    const tablePickerPanel = tablePicker.querySelector('[data-table-picker-panel]');
    const tablePickerGrid = tablePicker.querySelector('[data-table-picker-grid]');
    const tablePickerSize = tablePicker.querySelector('[data-table-picker-size]');
    const contextMenu = ownerDocument.createElement('div');
    contextMenu.className = 'editor-context-menu';
    contextMenu.hidden = true;
    contextMenu.setAttribute('role', 'menu');
    contextMenu.setAttribute('aria-label', 'Formato y opciones de tabla');
    contextMenu.tabIndex = -1;
    root.append(contextMenu);

    let tablePickerTarget = null;
    let contextTarget = null;
    let contextAnchor = null;
    let hoverTarget = null;
    let inlineHideTimeout = null;
    let inlineFadeTimeout = null;

    function selectPosition(position) {
        if (!Number.isInteger(position)) return false;
        const safePosition = Math.max(0, Math.min(position, editor.state.doc.content.size));
        const selection = Selection.near(editor.state.doc.resolve(safePosition), 1);
        editor.view.dispatch(editor.state.tr.setSelection(selection));
        editor.view.focus();
        return true;
    }

    function tableAt(position) {
        if (!Number.isInteger(position)) return null;
        const resolved = editor.state.doc.resolve(Math.max(0, Math.min(position, editor.state.doc.content.size)));
        for (let depth = resolved.depth; depth > 0; depth--) {
            const node = resolved.node(depth);
            if (node.type.name === 'table') {
                return { node, position: resolved.before(depth) };
            }
        }
        return null;
    }

    function insertTable(rows, cols, position = null) {
        const existingTable = tableAt(position);
        if (existingTable) {
            const content = Array.from({ length: rows }, (_, row) => ({
                type: 'tableRow',
                content: Array.from({ length: cols }, () => ({
                    type: row === 0 ? 'tableHeader' : 'tableCell',
                    content: [{ type: 'paragraph' }],
                })),
            }));
            editor.chain().focus().insertContentAt(existingTable.position + existingTable.node.nodeSize, {
                type: 'table',
                content,
            }).run();
            return;
        }
        if (Number.isInteger(position)) selectPosition(position);
        editor.chain().focus().insertTable({ rows, cols, withHeaderRow: true }).run();
    }

    function updateTablePicker(rows, cols) {
        tablePickerSize.textContent = `${rows} × ${cols}`;
        for (const cell of tablePickerGrid.querySelectorAll('[data-grid-row]')) {
            const selected = Number(cell.dataset.gridRow) <= rows && Number(cell.dataset.gridColumn) <= cols;
            cell.classList.toggle('is-selected', selected);
            cell.setAttribute('aria-selected', String(selected));
        }
    }

    function closeTablePicker() {
        tablePickerPanel.hidden = true;
        root.classList.remove('is-table-picker-open');
        tablePickerButton.setAttribute('aria-expanded', 'false');
        tablePickerPanel.classList.remove('is-contextual');
        tablePickerPanel.style.removeProperty('left');
        tablePickerPanel.style.removeProperty('top');
        tablePickerTarget = null;
    }

    function openTablePicker(position = null, anchor = null) {
        closeContextMenu();
        tablePickerTarget = Number.isInteger(position) ? position : null;
        tablePickerPanel.hidden = false;
        root.classList.add('is-table-picker-open');
        tablePickerButton.setAttribute('aria-expanded', 'true');
        updateTablePicker(3, 3);
        if (anchor) {
            tablePickerPanel.classList.add('is-contextual');
            tablePickerPanel.style.left = `${anchor.left}px`;
            tablePickerPanel.style.top = `${anchor.top}px`;
            const bounds = tablePickerPanel.getBoundingClientRect();
            tablePickerPanel.style.left = `${Math.max(8, Math.min(anchor.left, ownerDocument.defaultView.innerWidth - bounds.width - 8))}px`;
            tablePickerPanel.style.top = `${Math.max(8, Math.min(anchor.top, ownerDocument.defaultView.innerHeight - bounds.height - 8))}px`;
        }
        const initialCell = tablePickerGrid.querySelector('[data-grid-row="3"][data-grid-column="3"]');
        tablePickerGrid.querySelectorAll('[data-grid-row]').forEach((cell) => { cell.tabIndex = cell === initialCell ? 0 : -1; });
        initialCell?.focus();
    }

    for (let row = 1; row <= 8; row++) {
        const rowElement = ownerDocument.createElement('div');
        rowElement.className = 'editor-table-picker-grid-row';
        rowElement.setAttribute('role', 'row');
        tablePickerGrid.append(rowElement);
        for (let col = 1; col <= 10; col++) {
            const cell = ownerDocument.createElement('button');
            cell.type = 'button';
            cell.className = 'editor-table-picker-cell';
            cell.dataset.gridRow = String(row);
            cell.dataset.gridColumn = String(col);
            cell.setAttribute('role', 'gridcell');
            cell.setAttribute('aria-label', `Insertar tabla de ${row} filas por ${col} columnas`);
            cell.setAttribute('aria-selected', 'false');
            cell.tabIndex = row === 1 && col === 1 ? 0 : -1;
            rowElement.append(cell);
        }
    }
    updateTablePicker(3, 3);
    tablePickerGrid.addEventListener('pointermove', (event) => {
        const cell = event.target.closest('[data-grid-row]');
        if (cell) updateTablePicker(Number(cell.dataset.gridRow), Number(cell.dataset.gridColumn));
    });
    tablePickerGrid.addEventListener('focusin', (event) => {
        const cell = event.target.closest('[data-grid-row]');
        if (cell) updateTablePicker(Number(cell.dataset.gridRow), Number(cell.dataset.gridColumn));
    });
    tablePickerGrid.addEventListener('click', (event) => {
        const cell = event.target.closest('[data-grid-row]');
        if (!cell) return;
        const { rows, cols } = { rows: Number(cell.dataset.gridRow), cols: Number(cell.dataset.gridColumn) };
        const target = tablePickerTarget;
        closeTablePicker();
        insertTable(rows, cols, target);
    });
    tablePickerGrid.addEventListener('keydown', (event) => {
        if (!['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        const cell = event.target.closest('[data-grid-row]');
        if (!cell) return;
        event.preventDefault();
        const row = Math.max(1, Math.min(8, Number(cell.dataset.gridRow) + (event.key === 'ArrowUp' ? -1 : event.key === 'ArrowDown' ? 1 : 0)));
        const col = Math.max(1, Math.min(10, Number(cell.dataset.gridColumn) + (event.key === 'ArrowLeft' ? -1 : event.key === 'ArrowRight' ? 1 : 0)));
        const next = tablePickerGrid.querySelector(`[data-grid-row="${row}"][data-grid-column="${col}"]`);
        tablePickerGrid.querySelectorAll('[data-grid-row]').forEach((item) => { item.tabIndex = item === next ? 0 : -1; });
        next?.focus();
    });

    const contextIconPaths = {
        table: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11M15 9v11M3 15h18"/>',
        insertTable: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11M15 9v11M3 15h18M21 2v4m-2-2h4"/>',
        addRowBefore: '<path d="M3 8h18M3 14h18M12 2v4m-3-1h6"/>',
        addRowAfter: '<path d="M3 6h18M3 12h18M12 16v6m-3-3h6"/>',
        deleteRow: '<path d="M3 7h18M3 14h18M8 3l8 8m0-8-8 8"/>',
        addColumnBefore: '<path d="M8 3v18M14 3v18M2 12h4m-2-3v6"/>',
        addColumnAfter: '<path d="M6 3v18M12 3v18M16 12h6m-3-3v6"/>',
        deleteColumn: '<path d="M7 3v18M14 3v18M3 8l8 8m0-8-8 8"/>',
        deleteTable: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11M15 9v11M5 2l14 20"/>',
        mergeCells: '<rect x="3" y="5" width="8" height="14" rx="1"/><rect x="13" y="5" width="8" height="14" rx="1"/><path d="M8 12h8m-8 0 2-2m-2 2 2 2m6-2-2-2m2 2-2 2"/>',
        splitCell: '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="M12 5v14M8 12h8m-8 0 2-2m-2 2 2 2m6-2-2-2m2 2-2 2"/>',
        paragraph: '<path d="M12 20V4H9a4 4 0 0 0 0 8h3m5 8V4H9"/>',
        heading: '<path d="M5 5v14m14-14v14M5 12h14"/>',
        bold: '<path d="M7 12h7a4 4 0 0 1 0 8H7V4h6a4 4 0 0 1 0 8"/>',
        italic: '<path d="M10 4h8M6 20h8m2-16L8 20"/>',
        underline: '<path d="M6 4v7a6 6 0 0 0 12 0V4M4 20h16"/>',
        strike: '<path d="M4 12h16M7 7a5 5 0 0 1 8-2m2 12a5 5 0 0 1-8 2"/>',
        highlight: '<path d="m15 4 5 5-8 8H7v-5Zm-8 8 5 5M4 20h16"/>',
        code: '<path d="m8 6-6 6 6 6m8-12 6 6-6 6m-2-14-4 16"/>',
        link: '<path d="m10 13 4-4m-5 6-2 2a3 3 0 0 1-4-4l4-4a3 3 0 0 1 4 0m2 1 2-2a3 3 0 0 1 4 4l-4 4a3 3 0 0 1-4 0"/>',
        'align-left': '<path d="M4 6h16M4 10h11M4 14h16M4 18h11"/>',
        'align-center': '<path d="M4 6h16M7 10h10M4 14h16M7 18h10"/>',
        'align-right': '<path d="M4 6h16M9 10h11M4 14h16M9 18h11"/>',
        'align-justify': '<path d="M4 6h16M4 10h16M4 14h16M4 18h16"/>',
        bulletList: '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
        orderedList: '<path d="M10 6h10m-10 6h10m-10 6h10M4 4h1v5M4 9h2m-2 6a1.5 1.5 0 0 1 2 1.5L4 19h3"/>',
        blockquote: '<path d="M10 11H5V7h5v6a4 4 0 0 1-4 4m13-6h-5V7h5v6a4 4 0 0 1-4 4"/>',
        codeBlock: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="m9 9-3 3 3 3m6-6 3 3-3 3"/>',
        image: '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="9" r="1.5"/><path d="m3 17 5-4 4 3 4-5 5 5"/>',
        undo: '<path d="m9 6-5 5 5 5m-5-5h10a5 5 0 0 1 5 5v2"/>',
        redo: '<path d="m15 6 5 5-5 5m5-5H10a5 5 0 0 0-5 5v2"/>',
        plus: '<path d="M12 5v14M5 12h14"/>',
        more: '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
    };
    const tableActions = new Set(['addRowBefore', 'addRowAfter', 'addColumnBefore', 'addColumnAfter', 'deleteRow', 'deleteColumn', 'deleteTable', 'mergeCells', 'splitCell']);
    const contextCategories = [
        { key: 'table', label: 'Tabla', icon: 'table', items: [
            ['insertTable', 'Insertar tabla'], ['addRowBefore', 'Insertar fila encima'], ['addRowAfter', 'Insertar fila debajo'],
            ['addColumnBefore', 'Insertar columna a la izquierda'], ['addColumnAfter', 'Insertar columna a la derecha'],
            ['mergeCells', 'Combinar celdas'], ['splitCell', 'Dividir celda'],
            ['deleteRow', 'Eliminar fila'], ['deleteColumn', 'Eliminar columna'], ['deleteTable', 'Eliminar tabla'],
        ] },
        { key: 'format', label: 'Formato / Texto', icon: 'bold', items: [
            ['bold', 'Negrita'], ['italic', 'Cursiva'], ['underline', 'Subrayado'], ['strike', 'Tachado'],
            ['highlight', 'Resaltar'], ['code', 'Código en línea'], ['link', 'Enlace'],
        ] },
        { key: 'headings', label: 'Encabezados', icon: 'heading', items: [
            ['paragraph', 'Párrafo normal'], ['heading-1', 'Encabezado 1 (H1)'], ['heading-2', 'Encabezado 2 (H2)'],
            ['heading-3', 'Encabezado 3 (H3)'], ['heading-4', 'Encabezado 4 (H4)'],
        ] },
        { key: 'alignment', label: 'Alineación', icon: 'align-left', items: [
            ['align-left', 'Izquierda'], ['align-center', 'Centrar'], ['align-right', 'Derecha'], ['align-justify', 'Justificar'],
        ] },
        { key: 'structure', label: 'Estructura y código', icon: 'bulletList', items: [
            ['bulletList', 'Viñetas'], ['orderedList', 'Numeración'], ['blockquote', 'Cita'], ['codeBlock', 'Bloque de código'],
        ] },
        { key: 'insert', label: 'Insertar', icon: 'image', items: [['image', 'Insertar imagen']] },
        { key: 'editing', label: 'Edición', icon: 'undo', items: [['undo', 'Deshacer'], ['redo', 'Rehacer']] },
    ];
    const tableContextButtons = [];
    const categoryMenus = new Map();

    function appendContextIcon(parent, action) {
        const wrapper = ownerDocument.createElement('span');
        wrapper.className = 'editor-context-icon';
        const iconName = action.startsWith('heading-') ? 'heading' : action;
        wrapper.innerHTML = icon(contextIconPaths[iconName] || contextIconPaths.more);
        parent.append(wrapper);
    }

    for (const category of contextCategories) {
        const wrapper = ownerDocument.createElement('div');
        wrapper.className = 'editor-context-category';
        wrapper.dataset.category = category.key;
        const trigger = ownerDocument.createElement('button');
        trigger.type = 'button';
        trigger.className = 'editor-context-category-trigger';
        trigger.setAttribute('role', 'menuitem');
        trigger.setAttribute('aria-haspopup', 'menu');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.dataset.contextCategory = category.key;
        appendContextIcon(trigger, category.icon);
        const triggerLabel = ownerDocument.createElement('span');
        triggerLabel.textContent = category.label;
        trigger.append(triggerLabel);
        const chevron = ownerDocument.createElement('span');
        chevron.className = 'editor-context-chevron';
        chevron.setAttribute('aria-hidden', 'true');
        chevron.textContent = '›';
        trigger.append(chevron);

        const submenu = ownerDocument.createElement('div');
        submenu.className = 'editor-context-submenu';
        submenu.setAttribute('role', 'menu');
        submenu.setAttribute('aria-label', category.label);
        submenu.hidden = true;
        for (const [action, label] of category.items) {
            const item = ownerDocument.createElement('button');
            item.type = 'button';
            item.setAttribute('role', 'menuitem');
            item.dataset.contextAction = action;
            appendContextIcon(item, action);
            const itemLabel = ownerDocument.createElement('span');
            itemLabel.textContent = label;
            item.append(itemLabel);
            if (category.key === 'table' && tableActions.has(action)) tableContextButtons.push(item);
            submenu.append(item);
        }
        wrapper.append(trigger, submenu);
        contextMenu.append(wrapper);
        categoryMenus.set(category.key, { wrapper, trigger, submenu });
    }

    function closeSubmenus(except = null) {
        for (const menu of categoryMenus.values()) {
            if (menu.wrapper === except) continue;
            menu.wrapper.classList.remove('is-open', 'is-flipped');
            menu.trigger.setAttribute('aria-expanded', 'false');
            menu.submenu.hidden = true;
        }
    }

    function openSubmenu(wrapper) {
        const menu = [...categoryMenus.values()].find((item) => item.wrapper === wrapper);
        if (!menu) return;
        closeSubmenus(wrapper);
        wrapper.classList.add('is-open');
        menu.trigger.setAttribute('aria-expanded', 'true');
        menu.submenu.hidden = false;
        menu.submenu.style.left = '-10000px';
        const triggerBounds = menu.trigger.getBoundingClientRect();
        const submenuBounds = menu.submenu.getBoundingClientRect();
        const view = ownerDocument.defaultView;
        const right = triggerBounds.right;
        const left = triggerBounds.left - submenuBounds.width;
        const flipLeft = right + submenuBounds.width > view.innerWidth - 8 && left >= 8;
        const submenuLeft = flipLeft ? left : Math.min(right, view.innerWidth - submenuBounds.width - 8);
        const submenuTop = Math.max(8, Math.min(triggerBounds.top, view.innerHeight - submenuBounds.height - 8));
        wrapper.classList.toggle('is-flipped', flipLeft);
        menu.submenu.style.left = `${Math.max(8, submenuLeft)}px`;
        menu.submenu.style.top = `${submenuTop}px`;
    }

    function closeContextMenu() {
        closeSubmenus();
        contextMenu.hidden = true;
        contextTarget = null;
        contextAnchor = null;
    }

    function positionContextMenu(left, top) {
        contextMenu.style.left = `${left}px`;
        contextMenu.style.top = `${top}px`;
        const bounds = contextMenu.getBoundingClientRect();
        contextMenu.style.left = `${Math.max(8, Math.min(left, ownerDocument.defaultView.innerWidth - bounds.width - 8))}px`;
        contextMenu.style.top = `${Math.max(8, Math.min(top, ownerDocument.defaultView.innerHeight - bounds.height - 8))}px`;
    }

    function keepContextMenuAnchored() {
        if (contextMenu.hidden) return;
        if (!contextAnchor?.element?.isConnected) {
            closeContextMenu();
            return;
        }
        const bounds = contextAnchor.element.getBoundingClientRect();
        const left = bounds.left + contextAnchor.offsetX;
        const top = bounds.top + contextAnchor.offsetY;
        const view = ownerDocument.defaultView;
        if (left < 0 || top < 0 || left > view.innerWidth || top > view.innerHeight) {
            closeContextMenu();
            return;
        }
        positionContextMenu(left, top);
        const openMenu = [...categoryMenus.values()].find((menu) => menu.wrapper.classList.contains('is-open'));
        if (openMenu) openSubmenu(openMenu.wrapper);
    }

    function openContextMenu(event) {
        if (!preview.hidden) return;
        hideInlineTableControls();
        closeTablePicker();
        closeSubmenus();
        event.preventDefault();
        const position = editor.view.posAtCoords({ left: event.clientX, top: event.clientY })?.pos ?? editor.state.selection.from;
        const target = event.target instanceof Element ? event.target : null;
        const inTable = Boolean(target?.closest('table'));
        const anchor = target && surface.contains(target) ? target : surface;
        const anchorBounds = anchor.getBoundingClientRect();
        contextTarget = { position, table: inTable };
        contextAnchor = {
            element: anchor,
            offsetX: event.clientX - anchorBounds.left,
            offsetY: event.clientY - anchorBounds.top,
        };
        tableContextButtons.forEach((button) => {
            const { contextAction } = button.dataset;
            const enabled = inTable && (contextAction === 'mergeCells'
                ? editor.can().mergeCells()
                : contextAction === 'splitCell' ? editor.can().splitCell() : true);
            button.disabled = !enabled;
            button.setAttribute('aria-disabled', String(!enabled));
        });
        contextMenu.hidden = false;
        positionContextMenu(event.clientX, event.clientY);
        contextMenu.querySelector('[data-context-category]')?.focus();
    }

    surface.addEventListener('contextmenu', openContextMenu);
    contextMenu.addEventListener('pointerdown', (event) => event.preventDefault());
    contextMenu.addEventListener('pointerover', (event) => {
        const category = event.target.closest('.editor-context-category');
        if (category && !category.classList.contains('is-open')) openSubmenu(category);
    });
    contextMenu.addEventListener('pointerout', (event) => {
        const category = event.target.closest('.editor-context-category');
        if (!category || (event.relatedTarget instanceof Node && category.contains(event.relatedTarget))) return;
        closeSubmenus();
    });
    contextMenu.addEventListener('click', async (event) => {
        const categoryTrigger = event.target.closest('[data-context-category]');
        if (categoryTrigger) {
            const category = categoryTrigger.closest('.editor-context-category');
            openSubmenu(category);
            category?.querySelector('.editor-context-submenu [role="menuitem"]:not(:disabled)')?.focus();
            return;
        }
        const item = event.target.closest('[data-context-action]');
        if (!item || item.disabled) return;
        const action = item.dataset.contextAction;
        const target = contextTarget;
        if (action === 'insertTable') {
            const bounds = item.getBoundingClientRect();
            openTablePicker(target?.position ?? null, { left: bounds.right + 6, top: bounds.top });
            return;
        }
        closeContextMenu();
        if (tableActions.has(action)) {
            if (target?.table) {
                if (action !== 'mergeCells') selectPosition(target.position);
                editor.chain().focus()[action]().run();
            }
            return;
        }
        await executeCommand(action);
    });
    contextMenu.addEventListener('keydown', (event) => {
        const submenu = event.target.closest('.editor-context-submenu');
        const currentMenu = submenu || contextMenu;
        const items = [...currentMenu.querySelectorAll('[role="menuitem"]')]
            .filter((item) => item.closest('[role="menu"]') === currentMenu && !item.closest('[hidden]') && !item.disabled);
        const index = items.indexOf(event.target);
        if (event.key === 'Escape') {
            if (submenu) {
                const category = submenu.closest('.editor-context-category');
                closeSubmenus();
                category?.querySelector('[data-context-category]')?.focus();
            } else {
                closeContextMenu();
                editor.commands.focus();
            }
        } else if (event.key === 'ArrowRight' && event.target.matches('[data-context-category]')) {
            event.preventDefault();
            const category = event.target.closest('.editor-context-category');
            openSubmenu(category);
            category?.querySelector('.editor-context-submenu [role="menuitem"]:not(:disabled)')?.focus();
        } else if (event.key === 'ArrowLeft' && submenu) {
            event.preventDefault();
            const category = submenu.closest('.editor-context-category');
            closeSubmenus();
            category?.querySelector('[data-context-category]')?.focus();
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            items[(index + (event.key === 'ArrowDown' ? 1 : items.length - 1)) % items.length]?.focus();
        } else if (event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            items[event.key === 'Home' ? 0 : items.length - 1]?.focus();
        }
    });

    function cancelInlineTableControlsHide() {
        if (inlineHideTimeout !== null) ownerDocument.defaultView.clearTimeout(inlineHideTimeout);
        inlineHideTimeout = null;
    }

    function setInlineTableControlsVisible(rowVisible, columnVisible) {
        if (inlineFadeTimeout !== null) ownerDocument.defaultView.clearTimeout(inlineFadeTimeout);
        inlineFadeTimeout = null;
        const elements = [
            [rowInsertButton, rowVisible], [rowInsertGuide, rowVisible],
            [columnInsertButton, columnVisible], [columnInsertGuide, columnVisible],
        ];
        for (const [element, visible] of elements) {
            if (visible) {
                if (element.hidden) {
                    element.hidden = false;
                    element.getBoundingClientRect();
                }
                element.classList.add('is-visible');
            } else {
                element.classList.remove('is-visible');
            }
        }
        if (elements.some(([element, visible]) => !visible && !element.hidden)) {
            inlineFadeTimeout = ownerDocument.defaultView.setTimeout(() => {
                for (const [element] of elements) {
                    if (!element.classList.contains('is-visible')) element.hidden = true;
                }
                inlineFadeTimeout = null;
            }, 120);
        }
    }

    function hideInlineTableControls() {
        cancelInlineTableControlsHide();
        hoverTarget = null;
        setInlineTableControlsVisible(false, false);
    }

    function scheduleInlineTableControlsHide() {
        cancelInlineTableControlsHide();
        inlineHideTimeout = ownerDocument.defaultView.setTimeout(() => {
            inlineHideTimeout = null;
            hideInlineTableControls();
        }, 100);
    }

    const rowInsertGuide = ownerDocument.createElement('span');
    rowInsertGuide.className = 'editor-table-inline-guide editor-table-inline-guide-row';
    rowInsertGuide.setAttribute('aria-hidden', 'true');
    rowInsertGuide.hidden = true;
    const columnInsertGuide = ownerDocument.createElement('span');
    columnInsertGuide.className = 'editor-table-inline-guide editor-table-inline-guide-column';
    columnInsertGuide.setAttribute('aria-hidden', 'true');
    columnInsertGuide.hidden = true;
    const plusIcon = icon(contextIconPaths.plus).replace('stroke-width="1.6"', 'stroke-width="1.5"');
    const rowInsertButton = ownerDocument.createElement('button');
    rowInsertButton.type = 'button';
    rowInsertButton.className = 'editor-table-inline-button editor-table-inline-row';
    rowInsertButton.innerHTML = plusIcon;
    rowInsertButton.setAttribute('aria-label', 'Insertar fila debajo');
    rowInsertButton.title = 'Insertar fila debajo';
    rowInsertButton.hidden = true;
    const columnInsertButton = ownerDocument.createElement('button');
    columnInsertButton.type = 'button';
    columnInsertButton.className = 'editor-table-inline-button editor-table-inline-column';
    columnInsertButton.innerHTML = plusIcon;
    columnInsertButton.setAttribute('aria-label', 'Insertar columna a la derecha');
    columnInsertButton.title = 'Insertar columna a la derecha';
    columnInsertButton.hidden = true;
    surface.append(rowInsertGuide, columnInsertGuide, rowInsertButton, columnInsertButton);

    function insertAdjacentToHover(axis) {
        const target = hoverTarget?.[axis];
        if (!target) return;
        hideInlineTableControls();
        selectPosition(target.position);
        editor.chain().focus()[target.command]().run();
    }
    [rowInsertButton, columnInsertButton].forEach((button) => {
        button.addEventListener('pointerdown', (event) => event.preventDefault());
        button.addEventListener('pointerenter', cancelInlineTableControlsHide);
        button.addEventListener('pointermove', cancelInlineTableControlsHide);
    });
    rowInsertButton.addEventListener('click', () => insertAdjacentToHover('row'));
    columnInsertButton.addEventListener('click', () => insertAdjacentToHover('column'));

    const dividerHitTolerance = 8;
    const tableActionLabels = {
        addRowBefore: 'Insertar fila encima',
        addRowAfter: 'Insertar fila debajo',
        addColumnBefore: 'Insertar columna a la izquierda',
        addColumnAfter: 'Insertar columna a la derecha',
    };

    function positionInCell(cell) {
        const bounds = cell.getBoundingClientRect();
        const point = editor.view.posAtCoords({ left: bounds.left + bounds.width / 2, top: bounds.top + bounds.height / 2 });
        return point?.pos ?? editor.view.posAtDOM(cell, 0);
    }

    function handleTableMouseMove(event) {
        if (event.target instanceof Node && (rowInsertButton.contains(event.target) || columnInsertButton.contains(event.target))) {
            cancelInlineTableControlsHide();
            return;
        }

        const surfaceBounds = surface.getBoundingClientRect();
        let horizontalCandidate = null;
        let verticalCandidate = null;
        const preferCandidate = (current, candidate) => current === null || candidate.distance < current.distance ? candidate : current;

        for (const table of editor.view.dom.querySelectorAll('table')) {
            const wrapper = table.closest('.tableWrapper') ?? table;
            const wrapperBounds = wrapper.getBoundingClientRect();
            if (event.clientX < wrapperBounds.left - dividerHitTolerance || event.clientX > wrapperBounds.right + dividerHitTolerance
                || event.clientY < wrapperBounds.top - dividerHitTolerance || event.clientY > wrapperBounds.bottom + dividerHitTolerance) {
                continue;
            }

            const tableBounds = table.getBoundingClientRect();
            const rows = [...table.rows];
            if (!rows.length) continue;

            const firstCell = rows[0].cells[0];
            const lastCell = rows[0].cells[rows[0].cells.length - 1];
            if (!firstCell || !lastCell) continue;

            if (event.clientX >= tableBounds.left - dividerHitTolerance && event.clientX <= tableBounds.right + dividerHitTolerance) {
                const horizontalLines = [{
                    line: tableBounds.top,
                    cell: firstCell,
                    command: 'addRowBefore',
                }];
                for (let index = 1; index < rows.length; index++) {
                    const previousBounds = rows[index - 1].getBoundingClientRect();
                    const currentBounds = rows[index].getBoundingClientRect();
                    horizontalLines.push({
                        line: (previousBounds.bottom + currentBounds.top) / 2,
                        cell: rows[index].cells[0],
                        command: 'addRowBefore',
                    });
                }
                horizontalLines.push({
                    line: tableBounds.bottom,
                    cell: rows[rows.length - 1].cells[0],
                    command: 'addRowAfter',
                });
                for (const divider of horizontalLines) {
                    const distance = Math.abs(event.clientY - divider.line);
                    if (distance <= dividerHitTolerance) {
                        horizontalCandidate = preferCandidate(horizontalCandidate, {
                            distance,
                            line: divider.line,
                            tableBounds,
                            cell: divider.cell,
                            command: divider.command,
                        });
                    }
                }
            }

            if (event.clientY >= tableBounds.top - dividerHitTolerance && event.clientY <= tableBounds.bottom + dividerHitTolerance) {
                const cells = [...rows[0].cells];
                const verticalLines = [{
                    line: tableBounds.left,
                    cell: firstCell,
                    command: 'addColumnBefore',
                }];
                for (let index = 1; index < cells.length; index++) {
                    const previousBounds = cells[index - 1].getBoundingClientRect();
                    const currentBounds = cells[index].getBoundingClientRect();
                    verticalLines.push({
                        line: (previousBounds.right + currentBounds.left) / 2,
                        cell: cells[index],
                        command: 'addColumnBefore',
                    });
                }
                verticalLines.push({
                    line: tableBounds.right,
                    cell: lastCell,
                    command: 'addColumnAfter',
                });
                for (const divider of verticalLines) {
                    const distance = Math.abs(event.clientX - divider.line);
                    if (distance <= dividerHitTolerance) {
                        verticalCandidate = preferCandidate(verticalCandidate, {
                            distance,
                            line: divider.line,
                            tableBounds,
                            cell: divider.cell,
                            command: divider.command,
                        });
                    }
                }
            }
        }

        if (!horizontalCandidate && !verticalCandidate) {
            scheduleInlineTableControlsHide();
            return;
        }
        cancelInlineTableControlsHide();
        hoverTarget = {
            row: horizontalCandidate ? {
                position: positionInCell(horizontalCandidate.cell),
                command: horizontalCandidate.command,
            } : null,
            column: verticalCandidate ? {
                position: positionInCell(verticalCandidate.cell),
                command: verticalCandidate.command,
            } : null,
        };
        const rowActionLabel = horizontalCandidate ? tableActionLabels[horizontalCandidate.command] : '';
        const columnActionLabel = verticalCandidate ? tableActionLabels[verticalCandidate.command] : '';

        if (horizontalCandidate) {
            const bounds = horizontalCandidate.tableBounds;
            rowInsertGuide.style.left = `${bounds.left - surfaceBounds.left}px`;
            rowInsertGuide.style.top = `${horizontalCandidate.line - surfaceBounds.top}px`;
            rowInsertGuide.style.width = `${bounds.width}px`;
            rowInsertButton.style.left = `${bounds.left - surfaceBounds.left}px`;
            rowInsertButton.style.top = `${horizontalCandidate.line - surfaceBounds.top}px`;
            rowInsertButton.setAttribute('aria-label', rowActionLabel);
            rowInsertButton.title = rowActionLabel;
        }
        if (verticalCandidate) {
            const bounds = verticalCandidate.tableBounds;
            columnInsertGuide.style.left = `${verticalCandidate.line - surfaceBounds.left}px`;
            columnInsertGuide.style.top = `${bounds.top - surfaceBounds.top}px`;
            columnInsertGuide.style.height = `${bounds.height}px`;
            columnInsertButton.style.left = `${verticalCandidate.line - surfaceBounds.left}px`;
            columnInsertButton.style.top = `${bounds.top - surfaceBounds.top}px`;
            columnInsertButton.setAttribute('aria-label', columnActionLabel);
            columnInsertButton.title = columnActionLabel;
        }
        setInlineTableControlsVisible(Boolean(horizontalCandidate), Boolean(verticalCandidate));
    }

    surface.addEventListener('mousemove', handleTableMouseMove);
    surface.addEventListener('pointerleave', (event) => {
        if (event.relatedTarget instanceof Node && (rowInsertButton.contains(event.relatedTarget) || columnInsertButton.contains(event.relatedTarget))) {
            cancelInlineTableControlsHide();
            return;
        }
        scheduleInlineTableControlsHide();
    });
    surface.addEventListener('keydown', (event) => {
        if (editor.view.dom.contains(event.target)) hideInlineTableControls();
    });
    surface.addEventListener('input', (event) => {
        if (editor.view.dom.contains(event.target)) hideInlineTableControls();
    });

    ownerDocument.defaultView.addEventListener('scroll', keepContextMenuAnchored, { capture: true, passive: true });
    ownerDocument.defaultView.addEventListener('resize', keepContextMenuAnchored);
    ownerDocument.addEventListener('pointerdown', (event) => {
        if (!contextMenu.contains(event.target) && !tablePicker.contains(event.target)) closeContextMenu();
        if (!tablePicker.contains(event.target) && !contextMenu.contains(event.target)) closeTablePicker();
    });
    ownerDocument.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeContextMenu();
            closeTablePicker();
            hideInlineTableControls();
        }
    });
    tablePickerButton.addEventListener('pointerdown', (event) => event.preventDefault());
    tablePickerButton.addEventListener('click', () => {
        if (tablePickerPanel.hidden) openTablePicker();
        else closeTablePicker();
    });

    async function executeCommand(command) {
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
        commands[command]?.(chain).run();
    }

    buttons.forEach((button) => {
        button.addEventListener('click', async () => {
            const { command } = button.dataset;
            if (command === 'preview') return togglePreview(button);
            if (command === 'insertTable') return;
            await executeCommand(command);
        });
    });

    picker.addEventListener('change', () => {
        insertImages([...picker.files], editor.state.selection.from);
        picker.value = '';
    });
    form.addEventListener('submit', (event) => {
        if (pending) event.preventDefault();
        synchronise(editor);
    });
    synchronise(editor);
}

document.querySelectorAll('[data-editor]:not([data-editor-ready])').forEach(activateEditor);

new MutationObserver((mutations) => {
    for (const mutation of mutations) {
        for (const node of mutation.addedNodes) {
            if (!(node instanceof Element)) continue;
            if (node.matches('[data-editor]')) activateEditor(node);
            node.querySelectorAll('[data-editor]').forEach(activateEditor);
        }
    }
}).observe(document.body, { childList: true, subtree: true });
