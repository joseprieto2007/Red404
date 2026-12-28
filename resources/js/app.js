import './rich-text.js';

let editorLoading = null;
const loadEditor = () => {
    if (editorLoading || !document.querySelector('[data-editor]')) return;
    editorLoading = import('./editor.js');
};

const themes = ['light', 'dark', 'system'];
const systemTheme = matchMedia('(prefers-color-scheme: dark)');
const page = document.documentElement;
const applyTheme = () => {
    const theme = page.dataset.preference;
    page.dataset.theme =
        theme === 'dark' || (theme === 'system' && systemTheme.matches) ? 'dark' : 'light';
};
systemTheme.addEventListener('change', applyTheme);
applyTheme();

document.querySelectorAll('[data-theme-option]').forEach((option) => {
    option.checked = option.value === page.dataset.preference;
    option.addEventListener('change', () => {
        if (!option.checked || !themes.includes(option.value)) return;
        page.dataset.preference = option.value;
        try { localStorage.setItem('red404-theme', option.value); } catch {}
        applyTheme();
    });
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Ocultar' : 'Mostrar';
        button.setAttribute('aria-pressed', String(show));
    });
});

const scheduleToast = (toast) => {
    if (toast.dataset.toastReady) return;
    toast.dataset.toastReady = 'true';
    window.setTimeout(() => {
        toast.classList.add('is-leaving');
        let removed = false;
        const remove = () => {
            if (removed) return;
            removed = true;
            const region = toast.closest('.toast-region');
            toast.remove();
            if (region && !region.querySelector('[data-toast]')) region.remove();
        };
        toast.addEventListener('animationend', remove, { once: true });
        window.setTimeout(remove, 500);
    }, 4000);
};

const initToasts = () => {
    document.querySelectorAll('[data-toast]').forEach(scheduleToast);
};

const createToastIcon = (type) => {
    const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    icon.setAttribute('class', 'ui-icon');
    icon.setAttribute('viewBox', '0 0 24 24');
    icon.setAttribute('fill', 'none');
    icon.setAttribute('stroke', 'currentColor');
    icon.setAttribute('stroke-width', '1.75');
    icon.setAttribute('stroke-linecap', 'round');
    icon.setAttribute('stroke-linejoin', 'round');
    icon.setAttribute('aria-hidden', 'true');
    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    if (type === 'error') {
        const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        circle.setAttribute('cx', '12');
        circle.setAttribute('cy', '12');
        circle.setAttribute('r', '9');
        path.setAttribute('d', 'M12 7.5V13m0 3.5h.01');
        icon.append(circle, path);
    } else {
        path.setAttribute('d', 'm5 12 5 5L20 7');
        icon.append(path);
    }

    return icon;
};

const showToast = (message, type = 'success') => {
    let region = document.querySelector('.toast-region');
    if (!region) {
        region = document.createElement('div');
        region.className = 'toast-region';
        document.body.append(region);
    }
    const toast = document.createElement('p');
    toast.className = `toast toast-${type}`;
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
    toast.dataset.toast = '';
    const text = document.createElement('span');
    text.textContent = message;
    toast.append(createToastIcon(type), text);
    region.append(toast);
    scheduleToast(toast);
};

initToasts();
document.addEventListener('livewire:navigated', initToasts);
document.addEventListener('livewire:init', () => {
    Livewire.on('toast', ({ message, type = 'success' }) => showToast(message, type));
});

const avatarPath = (url) => {
    try { return new URL(url, window.location.origin).pathname; } catch { return ''; }
};

const setAvatarPreview = (preview, src) => {
    let image = preview.querySelector('img');
    if (!image) {
        preview.textContent = '';
        image = document.createElement('img');
        image.alt = '';
        preview.append(image);
    }
    image.src = src;
};

const initAvatarPickers = () => {
    document.querySelectorAll('[data-avatar-form]').forEach((form) => {
        if (form.dataset.avatarReady) return;
        form.dataset.avatarReady = 'true';
        const input = form.querySelector('[data-avatar-input]');
        const preview = form.querySelector('[data-avatar-preview]');
        const status = form.querySelector('[data-avatar-status]');
        if (!input || !preview || !status) return;

        input.addEventListener('change', async () => {
            const file = input.files?.[0];
            if (!file) return;
            const previousMarkup = preview.innerHTML;
            const localUrl = URL.createObjectURL(file);
            setAvatarPreview(preview, localUrl);
            const data = new FormData(form);
            status.textContent = 'Guardando foto…';
            input.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: data,
                    credentials: 'same-origin',
                });
                if (!response.ok) {
                    const payload = await response.json().catch(() => null);
                    throw new Error(payload?.errors?.avatar?.[0] ?? payload?.message ?? 'No se pudo guardar la foto.');
                }
                const payload = await response.json();
                setAvatarPreview(preview, payload.url);
                const base = avatarPath(form.dataset.avatarBase ?? '');
                if (base) {
                    document.querySelectorAll('img.avatar').forEach((image) => {
                        if (avatarPath(image.src) === base) image.src = payload.url;
                    });
                }
                status.textContent = 'Foto de perfil actualizada.';
                showToast('Tu foto de perfil se ha actualizado.');
            } catch (error) {
                preview.innerHTML = previousMarkup;
                status.textContent = error instanceof Error ? error.message : 'No se pudo guardar la foto.';
            } finally {
                URL.revokeObjectURL(localUrl);
                input.disabled = false;
                input.value = '';
            }
        });
    });
};

initAvatarPickers();
document.addEventListener('livewire:navigated', initAvatarPickers);

const bioPreview = (text) => {
    const bounds = text.getBoundingClientRect();
    const lineHeight = parseFloat(getComputedStyle(text).lineHeight);
    if (bounds.height < 2.5 * lineHeight) return null;

    const full = text.textContent;
    const range = document.createRange();
    const characters = new Intl.Segmenter('es', { granularity: 'grapheme' });
    let thirdLineStart = null;
    for (const { index, segment } of characters.segment(full)) {
        range.setStart(text.firstChild, index);
        range.setEnd(text.firstChild, index + segment.length);
        const rect = range.getBoundingClientRect();
        const line = Math.floor((rect.top + rect.height / 2 - bounds.top) / lineHeight);
        if (line < 2) continue;
        thirdLineStart ??= index;
        if (line === 2 && rect.right <= bounds.left + bounds.width / 2) continue;

        const prefix = full.slice(0, index);
        const lastSpace = prefix.lastIndexOf(' ');
        const cut = lastSpace > thirdLineStart && !/\s/.test(segment) ? lastSpace : index;
        return full.slice(0, cut).trimEnd() + '…';
    }
    return null;
};

const initBioToggles = () => {
    document.querySelectorAll('[data-bio-toggle]').forEach((button) => {
        if (button.dataset.bioReady) return;
        const text = button.closest('[data-bio]')?.querySelector('[data-bio-text]');
        if (!text) return;
        button.dataset.bioReady = 'true';
        const full = text.textContent;
        let preview;
        const render = () => {
            const expanded = button.getAttribute('aria-expanded') === 'true';
            text.textContent = expanded ? full : preview ?? full;
            text.classList.toggle('bio-preview', !expanded && preview !== null);
            button.hidden = preview === null;
            button.textContent = expanded ? 'Leer menos' : 'Leer más';
        };
        let width;
        new ResizeObserver(([entry]) => {
            if (width === entry.contentRect.width) return;
            width = entry.contentRect.width;
            text.classList.remove('bio-preview');
            text.textContent = full;
            preview = bioPreview(text);
            if (preview === null) button.setAttribute('aria-expanded', 'false');
            render();
        }).observe(text.parentElement);
        button.addEventListener('click', () => {
            button.setAttribute('aria-expanded', String(button.getAttribute('aria-expanded') !== 'true'));
            render();
        });
    });
};

initBioToggles();
document.addEventListener('livewire:navigated', initBioToggles);

const resizeTextarea = (textarea) => {
    if (!(textarea instanceof HTMLTextAreaElement)) return;
    textarea.style.height = 'auto';
    textarea.style.height = `${textarea.scrollHeight}px`;
};

const initTextarea = (textarea) => {
    resizeTextarea(textarea);
    if (textarea.matches('[data-autofocus]:not([data-autofocus-ready])')) {
        textarea.dataset.autofocusReady = 'true';
        textarea.focus();
    }
};

document.addEventListener('input', (event) => {
    if (event.target instanceof HTMLTextAreaElement) resizeTextarea(event.target);
});
document.addEventListener('keydown', (event) => {
    if (!(event.target instanceof HTMLTextAreaElement)
        || !event.target.closest('.comment-composer')
        || event.key !== 'Enter'
        || event.shiftKey
        || event.isComposing) {
        return;
    }

    event.preventDefault();
    event.target.closest('form')?.requestSubmit();
});
const skeletons = new IntersectionObserver((entries, observer) => {
    for (const entry of entries) {
        if (!entry.target.isConnected) observer.unobserve(entry.target);
        else entry.target.classList.toggle('animation-paused', !entry.isIntersecting);
    }
});
const updateVisibility = () => document.documentElement.classList.toggle('tab-hidden', document.hidden);
document.addEventListener('visibilitychange', updateVisibility);
updateVisibility();

const dynamicControls = 'textarea, [data-editor], .post-list-skeleton, .discussion-list-skeleton, .paginated-list-skeleton';
const initControl = (element) => {
    if (element instanceof HTMLTextAreaElement) initTextarea(element);
    else if (element.hasAttribute('data-editor')) loadEditor();
    else skeletons.observe(element);
};
document.querySelectorAll(dynamicControls).forEach(initControl);
new MutationObserver((mutations) => {
    for (const mutation of mutations) {
        for (const node of mutation.addedNodes) {
            if (!(node instanceof Element)) continue;
            if (node.matches(dynamicControls)) initControl(node);
            node.querySelectorAll(dynamicControls).forEach(initControl);
        }
    }
}).observe(document.body, { childList: true, subtree: true });

const initCategoryPickers = () => {
    document.querySelectorAll('[data-category-select]').forEach((select) => {
        if (select.dataset.categoryReady) return;
        select.dataset.categoryReady = 'true';
        const field = select.closest('div')?.querySelector('[data-custom-category-field]');
        const input = field?.querySelector('input');
        if (!field || !input) return;

        const update = () => {
            const custom = select.value === select.dataset.customCategoryId;
            field.hidden = !custom;
            input.required = custom;
            if (custom) {
                select.removeAttribute('name');
                input.name = 'category_name';
            } else {
                select.name = 'category_id';
                input.removeAttribute('name');
            }
        };

        select.addEventListener('change', update);
        update();
    });
};

initCategoryPickers();
document.addEventListener('livewire:navigated', initCategoryPickers);

const initBulkSelection = (root = document) => {
    root.querySelectorAll('[data-bulk-scope]').forEach((scope) => {
        if (scope.dataset.bulkReady) return;
        scope.dataset.bulkReady = 'true';
        const items = [...scope.querySelectorAll('[data-bulk-item]')];
        const selectAll = scope.querySelector('[data-bulk-select-all]');
        const form = scope.querySelector('[data-bulk-form]');
        const count = form?.querySelector('[data-bulk-count]');
        const update = () => {
            const selected = items.filter((item) => item.checked);
            if (form) form.hidden = selected.length === 0;
            if (count) count.textContent = selected.length;
            if (selectAll) {
                selectAll.checked = items.length > 0 && selected.length === items.length;
                selectAll.indeterminate = selected.length > 0 && selected.length < items.length;
            }
        };

        items.forEach((item) => item.addEventListener('change', update));
        selectAll?.addEventListener('change', () => {
            items.forEach((item) => { item.checked = selectAll.checked; });
            update();
        });
        form?.addEventListener('submit', () => {
            form.querySelectorAll('[data-bulk-hidden]').forEach((input) => input.remove());
            items.filter((item) => item.checked).forEach((item) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = item.name;
                input.value = item.value;
                input.dataset.bulkHidden = '';
                form.append(input);
            });
        });
        update();
    });
};

initBulkSelection();
document.addEventListener('livewire:navigated', () => initBulkSelection());

document.addEventListener('click', (event) => {
    const listTrigger = event.target instanceof Element
        ? event.target.closest('[data-list-loading]')
        : null;
    const listState = listTrigger?.closest('.paginated-list-state');
    if (listState) listState.classList.add('is-list-loading');

    const trigger = event.target instanceof Element
        ? event.target.closest('[data-pagination-scroll]')
        : null;
    if (!trigger || !document.querySelector('.home-post-list-state')) return;
    const start = window.scrollY;
    const target = 0;
    const duration = 500;
    const startedAt = performance.now();
    const animate = (timestamp) => {
        const progress = Math.min((timestamp - startedAt) / duration, 1);
        const eased = progress < .5
            ? 4 * progress * progress * progress
            : 1 - Math.pow(-2 * progress + 2, 3) / 2;
        window.scrollTo(0, start + (target - start) * eased);
        if (progress < 1) window.requestAnimationFrame(animate);
    };
    window.requestAnimationFrame(animate);
}, true);

const animatePostAction = (button) => {
    button.classList.remove('is-actioning');
    void button.offsetWidth;
    button.classList.add('is-actioning');
    window.clearTimeout(button.actionAnimationTimer);
    button.actionAnimationTimer = window.setTimeout(() => {
        button.classList.remove('is-actioning');
    }, 900);
};

new MutationObserver((mutations) => {
    mutations.forEach((mutation) => {
        if (!(mutation.target instanceof HTMLButtonElement)
            || !mutation.target.matches('.action-like, .action-bookmark, .post-like-toggle')
            || mutation.oldValue === mutation.target.getAttribute('aria-pressed')) {
            return;
        }

        animatePostAction(mutation.target);
    });
}).observe(document.body, {
    attributes: true,
    attributeFilter: ['aria-pressed'],
    attributeOldValue: true,
    subtree: true,
});

const createCloseIcon = () => {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'ui-icon');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '1.75');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');
    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('d', 'M6 6l12 12M18 6 6 18');
    svg.append(path);
    return svg;
};

const initTagInputs = () => {
    document.querySelectorAll('[data-tag-input]').forEach((root) => {
        if (root.dataset.tagInputReady === 'true') return;
        root.dataset.tagInputReady = 'true';

        const list = root.querySelector('[data-tag-chips]');
        const entry = root.querySelector('[data-tag-entry]');
        const count = root.closest('.composer-tags')?.querySelector('[data-tag-count]');
        const feedback = root.closest('.composer-tags')?.querySelector('[data-tag-feedback]');
        if (!list || !entry) return;
        const limit = Number(root.dataset.max) || 5;
        const hiddenInputName = root.dataset.tagName || 'tag_names[]';
        const emptyPlaceholder = root.dataset.emptyPlaceholder || 'Escribe una etiqueta y pulsa Enter';
        const chips = () => [...list.querySelectorAll('[data-tag-chip]')];
        const say = (message = '') => {
            if (feedback) feedback.textContent = message;
            entry.setAttribute('aria-invalid', String(Boolean(message)));
        };
        const sync = () => {
            const total = chips().length;
            const full = total >= limit;
            entry.placeholder = full ? 'Límite de etiquetas alcanzado' : emptyPlaceholder;
            if (count) {
                count.textContent = `${total}`;
                count.classList.toggle('is-limit', full);
            }
        };
        const removeChip = (chip) => {
            chip.remove();
            say('');
            sync();
            entry.focus();
        };
        const addTag = (raw) => {
            const name = raw.trim().replace(/\s+/g, ' ');
            if (!name) return true;
            if (name.length > 80) {
                say('Cada etiqueta puede tener hasta 80 caracteres.');
                return false;
            }
            if (chips().some((chip) => (chip.dataset.tagName ?? '').toLowerCase() === name.toLowerCase())) {
                say('Esa etiqueta ya está añadida.');
                entry.value = '';
                return true;
            }
            if (chips().length >= limit) {
                say(`Puedes añadir hasta ${limit} etiquetas.`);
                entry.value = '';
                sync();
                return false;
            }

            const chip = document.createElement('li');
            chip.className = 'tag-chip';
            chip.dataset.tagChip = '';
            chip.dataset.tagName = name;
            const label = document.createElement('span');
            label.textContent = name;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.dataset.tagRemove = '';
            remove.setAttribute('aria-label', `Quitar ${name}`);
            remove.append(createCloseIcon());
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = hiddenInputName;
            hidden.value = name;
            chip.append(label, remove, hidden);
            list.append(chip);
            entry.value = '';
            say('');
            sync();
            return true;
        };

        entry.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                addTag(entry.value);
            } else if (event.key === 'Backspace' && entry.value === '' && chips().length > 0) {
                removeChip(chips().at(-1));
            }
        });
        entry.addEventListener('input', () => {
            if (feedback?.textContent) say('');
        });
        root.addEventListener('click', (event) => {
            const button = event.target instanceof Element ? event.target.closest('[data-tag-remove]') : null;
            if (button) {
                const chip = button.closest('[data-tag-chip]');
                if (chip) removeChip(chip);
                return;
            }
            if (!(event.target instanceof HTMLInputElement)) entry.focus();
        });
        root.closest('form')?.addEventListener('submit', (event) => {
            if (!entry.value.trim()) return;
            if (!addTag(entry.value)) event.preventDefault();
        });
        sync();
    });
};

initTagInputs();
document.addEventListener('livewire:navigated', initTagInputs);

const initPinDurationInputs = () => {
    document.querySelectorAll('[data-pin-custom-radio]').forEach((radio) => {
        if (radio.dataset.ready === 'true') return;
        radio.dataset.ready = 'true';
        const form = radio.form;
        const customInput = form?.querySelector('[data-pin-custom-input]');
        if (!form || !customInput) return;
        const sync = () => {
            customInput.disabled = !radio.checked;
            customInput.required = radio.checked;
        };
        form.querySelectorAll('input[name="duration"]').forEach((option) => option.addEventListener('change', sync));
        sync();
    });
};

initPinDurationInputs();
document.addEventListener('livewire:navigated', initPinDurationInputs);

const openImageLightbox = (image) => {
    if (document.querySelector('.image-lightbox')) return;

    const dialog = document.createElement('dialog');
    dialog.className = 'image-lightbox';
    dialog.setAttribute('aria-label', image.alt || 'Vista ampliada de la imagen');

    const enlarged = document.createElement('img');
    enlarged.src = image.currentSrc || image.src;
    enlarged.alt = image.alt || '';

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'image-lightbox-close';
    close.setAttribute('aria-label', 'Cerrar imagen');
    close.innerHTML = '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg>';
    close.addEventListener('click', () => dialog.close());

    let scale = 1;
    const updateScale = (nextScale) => {
        scale = Math.min(3, Math.max(.5, nextScale));
        enlarged.style.transform = `scale(${scale})`;
        reset.textContent = `${Math.round(scale * 100)}%`;
    };
    const controls = document.createElement('div');
    controls.className = 'image-lightbox-controls';
    const zoomOut = document.createElement('button');
    zoomOut.type = 'button';
    zoomOut.className = 'image-lightbox-zoom-button';
    zoomOut.setAttribute('aria-label', 'Alejar imagen');
    zoomOut.innerHTML = '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14" /></svg>';
    zoomOut.addEventListener('click', () => updateScale(scale - .25));
    const reset = document.createElement('button');
    reset.type = 'button';
    reset.className = 'image-lightbox-zoom-level';
    reset.setAttribute('aria-label', 'Restablecer zoom');
    reset.textContent = '100%';
    reset.addEventListener('click', () => updateScale(1));
    const zoomIn = document.createElement('button');
    zoomIn.type = 'button';
    zoomIn.className = 'image-lightbox-zoom-button';
    zoomIn.setAttribute('aria-label', 'Acercar imagen');
    zoomIn.innerHTML = '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M12 5v14" /></svg>';
    zoomIn.addEventListener('click', () => updateScale(scale + .25));
    controls.append(zoomOut, reset, zoomIn);

    dialog.append(enlarged, close, controls);
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('lightbox-open');
        dialog.remove();
    }, { once: true });
    document.body.append(dialog);
    document.documentElement.classList.add('lightbox-open');
    dialog.showModal();
    close.focus();
};

document.addEventListener('click', (event) => {
    const badgeButton = event.target.closest('[data-badge-open]');
    if (badgeButton) {
        document.querySelector(badgeButton.dataset.badgeOpen)?.showModal();
        return;
    }

    if (event.target.matches('dialog.badge-dialog')) {
        event.target.close();
        return;
    }

    const badgeClose = event.target.closest('[data-badge-close]');
    if (badgeClose) {
        badgeClose.closest('dialog')?.close();
        return;
    }

    const openButton = event.target.closest('[data-pin-open]');
    if (openButton) {
        document.querySelector(openButton.dataset.pinOpen)?.showModal();
        return;
    }

    const closeButton = event.target.closest('[data-pin-close]');
    if (closeButton) closeButton.closest('dialog')?.close();
});

const notificationReadStorageKey = 'red404-notifications-read-at';
const pageLoadedAt = Date.now();

window.addEventListener('pageshow', (event) => {
    let notificationsReadAt = 0;
    try { notificationsReadAt = Number(localStorage.getItem(notificationReadStorageKey) || 0); } catch {}
    if (event.persisted || notificationsReadAt > pageLoadedAt) {
        window.setTimeout(() => window.location.reload(), 50);
    }
});

const notificationsPage = document.querySelector('[data-notifications-page]');
if (notificationsPage) {
    let notificationsMarkedAsRead = false;
    window.addEventListener('pagehide', () => {
        if (notificationsMarkedAsRead) return;
        notificationsMarkedAsRead = true;
        try { localStorage.setItem(notificationReadStorageKey, String(Date.now())); } catch {}
        fetch(notificationsPage.dataset.readAllUrl, {
            method: 'PATCH',
            keepalive: true,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
        });
    });
}

const focusCommentFromHash = () => {
    const targetId = window.location.hash.slice(1);
    if (!targetId.startsWith('comment-')) return;
    const target = document.getElementById(targetId);
    if (!target) return;

    let replies = target.closest('.comment-replies');
    while (replies) {
        const toggle = replies.previousElementSibling?.previousElementSibling;
        if (toggle?.matches('.comment-replies-toggle')) toggle.checked = true;
        replies = replies.parentElement?.closest('.comment-replies');
    }

    target.classList.remove('notification-focus-target');
    void target.offsetWidth;
    target.classList.add('notification-focus-target');
    target.scrollIntoView({ block: 'center' });
    window.setTimeout(() => target.classList.remove('notification-focus-target'), 2800);
};

focusCommentFromHash();
document.addEventListener('livewire:navigated', focusCommentFromHash);

const initImagePreviews = () => {
    document.querySelectorAll('.post-detail .rich-text img').forEach((image) => {
        if (image.dataset.lightboxReady === 'true') return;
        image.dataset.lightboxReady = 'true';
        image.tabIndex = 0;
        image.setAttribute('role', 'button');
        image.setAttribute('aria-label', image.alt || 'Ampliar imagen');
        image.addEventListener('click', () => openImageLightbox(image));
        image.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            event.preventDefault();
            openImageLightbox(image);
        });
    });
};

const initBadgePreview = () => {
    const fileInput = document.querySelector('#badge-icon-file');
    const svgInput = document.querySelector('#badge-icon-svg');
    const preview = document.querySelector('#badge-preview-icon');
    const empty = document.querySelector('#badge-preview-empty');
    const color = document.querySelector('#badge-color');
    const name = document.querySelector('#badge-name');
    const description = document.querySelector('#badge-description');
    if (!fileInput || !svgInput || !preview || preview.dataset.ready === 'true') return;
    preview.dataset.ready = 'true';
    let fileSvg = '';
    let filePreviewUrl = '';
    const initialMarkup = preview.innerHTML;

    const render = (svg) => {
        const documentFragment = new DOMParser().parseFromString(svg, 'image/svg+xml');
        const root = documentFragment.documentElement;
        if (!root || root.nodeName.toLowerCase() !== 'svg' || documentFragment.querySelector('parsererror')) {
            preview.replaceChildren();
            if (empty) empty.hidden = false;
            return;
        }
        root.querySelectorAll('script, style, foreignObject, [onload], [onclick], [onerror]').forEach((node) => node.remove());
        root.querySelectorAll('[href], [xlink\\:href]').forEach((node) => {
            ['href', 'xlink:href'].forEach((attribute) => {
                const value = node.getAttribute(attribute);
                if (value && !value.startsWith('#')) node.removeAttribute(attribute);
            });
        });
        preview.innerHTML = root.outerHTML;
        if (empty) empty.hidden = true;
    };
    const restoreInitial = () => {
        preview.innerHTML = initialMarkup;
        if (empty) empty.hidden = initialMarkup.trim() !== '';
    };
    const update = () => {
        const source = fileSvg || svgInput.value.trim();

        if (source) {
            render(source);

            return;
        }

        restoreInitial();
    };

    fileInput.addEventListener('change', async () => {
        const file = fileInput.files?.[0];
        if (filePreviewUrl) URL.revokeObjectURL(filePreviewUrl);
        filePreviewUrl = '';
        if (file?.type === 'image/webp') {
            fileSvg = '';
            filePreviewUrl = URL.createObjectURL(file);
            const image = document.createElement('img');
            image.src = filePreviewUrl;
            image.alt = 'Vista previa de la insignia';
            preview.replaceChildren(image);
            if (empty) empty.hidden = true;

            return;
        }
        fileSvg = file ? await file.text() : '';
        update();
    });
    svgInput.addEventListener('input', update);
    color?.addEventListener('input', () => {
        preview.closest('.badge-editor-modal-preview')?.style.setProperty('--badge-color', color.value);
    });
    name?.addEventListener('input', () => {
        const title = document.querySelector('#badge-preview-title');
        if (title) title.textContent = name.value || 'Nombre de la insignia';
    });
    description?.addEventListener('input', () => {
        const text = document.querySelector('#badge-preview-description');
        if (text) text.textContent = description.value || 'Descripción de la insignia';
    });
    update();
};

const initBadgeSorting = () => {
    const list = document.querySelector('[data-badge-sort-list]');
    const form = document.querySelector('[data-badge-sort-form]');
    const fields = form?.querySelector('[data-badge-sort-fields]');
    if (!list || !form || !fields || list.dataset.ready === 'true') return;
    list.dataset.ready = 'true';
    let dragged = null;

    const updateFields = () => {
        fields.replaceChildren(...[...list.querySelectorAll('[data-badge-id]')].map((row) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'badge_ids[]';
            input.value = row.dataset.badgeId;
            return input;
        }));
    };

    list.querySelectorAll('[data-badge-id]').forEach((row) => {
        row.addEventListener('dragstart', (event) => {
            dragged = row;
            row.classList.add('is-dragging');
            event.dataTransfer.effectAllowed = 'move';
        });
        row.addEventListener('dragend', () => {
            row.classList.remove('is-dragging');
            dragged = null;
        });
        row.addEventListener('dragover', (event) => event.preventDefault());
        row.addEventListener('drop', (event) => {
            event.preventDefault();
            if (!dragged || dragged === row) return;
            const bounds = row.getBoundingClientRect();
            row.parentNode.insertBefore(dragged, event.clientY < bounds.top + bounds.height / 2 ? row : row.nextSibling);
            updateFields();
        });
    });
    updateFields();
};

const initRoleSorting = () => {
    const list = document.querySelector('[data-role-sort-list]');
    const form = document.querySelector('[data-role-sort-form]');
    const fields = form?.querySelector('[data-role-sort-fields]');
    if (!list || !form || !fields || list.dataset.ready === 'true') return;
    list.dataset.ready = 'true';
    let dragged = null;

    const updateFields = () => {
        fields.replaceChildren(...[...list.querySelectorAll('[data-role-id]')].map((row) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'role_ids[]';
            input.value = row.dataset.roleId;
            return input;
        }));
    };

    list.querySelectorAll('[data-role-id]').forEach((row) => {
        row.addEventListener('dragstart', (event) => {
            dragged = row;
            row.classList.add('is-dragging');
            event.dataTransfer.effectAllowed = 'move';
        });
        row.addEventListener('dragend', () => {
            row.classList.remove('is-dragging');
            dragged = null;
        });
        row.addEventListener('dragover', (event) => event.preventDefault());
        row.addEventListener('drop', (event) => {
            event.preventDefault();
            if (!dragged || dragged === row) return;
            const bounds = row.getBoundingClientRect();
            row.parentNode.insertBefore(dragged, event.clientY < bounds.top + bounds.height / 2 ? row : row.nextSibling);
            updateFields();
        });
    });
    updateFields();
};

const initRolePreview = () => {
    const panel = document.querySelector('.role-preview-panel');
    const color = document.querySelector('#role-color');
    const postColor = document.querySelector('#role-post-color');
    const colorPicker = document.querySelector('[data-role-color-picker="#role-color"]');
    const postColorPicker = document.querySelector('[data-role-color-picker="#role-post-color"]');
    const postColorEnabled = document.querySelector('[name="post_color_enabled"]');
    const label = document.querySelector('#role-label');
    if (!panel || panel.dataset.ready === 'true') return;
    panel.dataset.ready = 'true';

    const update = () => {
        panel.style.setProperty('--role-color', color?.value || '#0757b5');
        panel.style.setProperty('--post-role-color', postColorEnabled?.checked ? (postColor?.value || color?.value || '#0757b5') : 'transparent');
        panel.querySelectorAll('[data-role-preview-label]').forEach((element) => {
            element.textContent = label?.value || 'Nombre visible';
        });
    };

    const syncPicker = (input, picker) => {
        const value = input?.value.trim();
        if (picker && /^#[0-9a-fA-F]{6}$/.test(value)) picker.value = value;
    };

    colorPicker?.addEventListener('input', () => {
        if (color) color.value = colorPicker.value.toUpperCase();
        update();
    });
    postColorPicker?.addEventListener('input', () => {
        if (postColor) postColor.value = postColorPicker.value.toUpperCase();
        if (postColorEnabled) postColorEnabled.checked = true;
        update();
    });
    color?.addEventListener('input', () => syncPicker(color, colorPicker));
    postColor?.addEventListener('input', () => {
        syncPicker(postColor, postColorPicker);
        if (postColorEnabled && postColor.value.trim() !== '') postColorEnabled.checked = true;
        update();
    });
    [color, postColor, label, postColorEnabled].forEach((input) => input?.addEventListener('input', update));
    postColorEnabled?.addEventListener('change', update);
    syncPicker(color, colorPicker);
    syncPicker(postColor, postColorPicker);
    update();
};

const initBadgeLevels = () => {
    const type = document.querySelector('#badge-rule-type');
    const roleFields = document.querySelector('[data-badge-role-fields]');
    const metricFields = document.querySelector('[data-badge-metric-fields]');
    const levels = document.querySelector('[data-badge-levels]');
    const list = document.querySelector('[data-badge-level-list]');
    const add = document.querySelector('[data-badge-level-add]');
    const previewList = document.querySelector('.badge-editor-preview-list');
    if (!type || !list || type.dataset.levelsReady === 'true') return;
    type.dataset.levelsReady = 'true';

    const setDisabled = (container, disabled) => {
        container?.querySelectorAll('input, textarea, select').forEach((field) => {
            field.disabled = disabled;
        });
    };
    const refresh = () => {
        const metric = type.value === 'metric';
        roleFields?.toggleAttribute('hidden', metric || type.value !== 'role');
        metricFields?.toggleAttribute('hidden', !metric);
        levels?.toggleAttribute('hidden', !metric);
        setDisabled(roleFields, metric || type.value !== 'role');
        setDisabled(metricFields, !metric);
        setDisabled(levels, !metric);
    };
    const renumber = () => {
        list.querySelectorAll('.badge-level-row').forEach((row, index) => {
            row.querySelector('legend').textContent = `Nivel ${index + 1}`;
            row.querySelectorAll('[name]').forEach((field) => {
                field.name = field.name.replace(/levels\[\d+\]/, `levels[${index}]`);
            });
        });
    };
    const syncPreviews = () => {
        if (!previewList) return;
        const rows = [...list.querySelectorAll('.badge-level-row')];
        while (previewList.children.length < rows.length && previewList.firstElementChild) {
            previewList.append(previewList.firstElementChild.cloneNode(true));
        }
        while (previewList.children.length > rows.length) {
            previewList.lastElementChild?.remove();
        }
        rows.forEach((row, index) => {
            const preview = previewList.children[index];
            const name = row.querySelector('[name$="[name]"]')?.value || 'Insignia';
            const color = row.querySelector('[name$="[color]"]')?.value || '#0757b5';
            const legend = row.querySelector('[name$="[legend]"]')?.value || 'Leyenda de la insignia';
            preview.style.setProperty('--badge-color', color);
            preview.querySelector('h2').textContent = name;
            preview.querySelector('p').textContent = legend;
        });
        const heading = previewList.closest('.badge-editor-preview-panel')?.querySelector('h2');
        if (heading) heading.textContent = `Vista previa de la familia (${rows.length})`;
    };
    type.addEventListener('change', refresh);
    add?.addEventListener('click', () => {
        const index = list.querySelectorAll('.badge-level-row').length;
        const row = document.createElement('fieldset');
        row.className = 'badge-level-row';
        row.innerHTML = `<legend>Nivel ${index + 1}</legend>
            <label>Nombre<input name="levels[${index}][name]" maxlength="100" required></label>
            <label>Umbral<input name="levels[${index}][threshold]" type="number" min="1" required></label>
            <label>Color<input name="levels[${index}][color]" type="text" pattern="#[0-9a-fA-F]{6}" maxlength="7" value="#0757b5" required></label>
            <label>Leyenda<textarea name="levels[${index}][legend]" rows="2" maxlength="1000" required></textarea></label>
            <label>Icono SVG personalizado<textarea name="levels[${index}][icon_svg]" rows="3" maxlength="100000"></textarea></label>
            <label>Archivo WebP personalizado<input name="levels[${index}][icon_file]" type="file" accept=".svg,.webp,image/svg+xml,image/webp"></label>
            <button type="button" class="button-secondary" data-badge-level-remove>Quitar nivel</button>`;
        list.append(row);
        refresh();
        syncPreviews();
    });
    list.addEventListener('click', (event) => {
        if (!event.target.closest('[data-badge-level-remove]') || list.children.length <= 1) return;
        event.target.closest('.badge-level-row').remove();
        renumber();
        syncPreviews();
    });
    list.addEventListener('input', syncPreviews);
    refresh();
    syncPreviews();
};

initImagePreviews();
initBadgePreview();
initBadgeLevels();
initBadgeSorting();
initRoleSorting();
initRolePreview();
document.addEventListener('livewire:navigated', initImagePreviews);
