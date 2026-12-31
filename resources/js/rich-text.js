const highlight = () => import('./syntax.js');

export async function highlightCode(container) {
    const blocks = container.querySelectorAll('pre code[class^="language-"]:not(.hljs)');
    if (!blocks.length) return;
    const { default: syntax } = await highlight();
    blocks.forEach((block) => syntax.highlightElement(block));
}

const openStandardDialog = ({ title, message, value = '', input = false, inputRequired = false, inputPlaceholder = '', confirmLabel = 'Aceptar', danger = false }) => new Promise((resolve) => {
    const dialog = document.createElement('dialog');
    dialog.className = `standard-dialog ${danger ? 'dialog-danger' : 'dialog-confirmation'}`;
    const form = document.createElement('form');
    form.method = 'dialog';
    const heading = document.createElement('h2');
    heading.textContent = title;
    const text = document.createElement('p');
    text.textContent = message;
    const field = input ? document.createElement('input') : null;
    if (field) {
        field.type = 'text';
        field.value = value;
        field.maxLength = 255;
        field.autocomplete = 'off';
        field.required = inputRequired;
        field.placeholder = inputPlaceholder;
    }
    const actions = document.createElement('div');
    actions.className = 'standard-dialog-actions';
    const cancel = document.createElement('button');
    cancel.type = 'button';
    cancel.textContent = 'Cancelar';
    const confirm = document.createElement('button');
    confirm.type = 'submit';
    confirm.className = danger ? 'danger' : 'primary';
    confirm.textContent = confirmLabel;
    actions.append(cancel, confirm);
    form.append(heading, text);
    if (field) form.append(field);
    form.append(actions);
    dialog.append(form);
    document.body.append(dialog);
    const finish = (result) => {
        dialog.close();
        dialog.remove();
        resolve(result);
    };
    cancel.addEventListener('click', () => finish(null));
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (field && inputRequired && !field.value.trim()) {
            field.reportValidity();
            return;
        }
        finish(field ? field.value.trim() : true);
    });
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        finish(null);
    }, { once: true });
    dialog.showModal();
    (field || cancel).focus();
});

export const openPrompt = (message, value = '') => openStandardDialog({
    title: 'Editar contenido',
    message,
    value,
    input: true,
    confirmLabel: 'Guardar',
});

const openVerificationDialog = (verificationUrl, emailUrl) => {
    const dialog = document.createElement('dialog');
    dialog.className = 'standard-dialog dialog-confirmation';
    const form = document.createElement('form');
    form.method = 'dialog';
    const header = document.createElement('div');
    header.className = 'verification-dialog-header';
    const heading = document.createElement('h2');
    heading.textContent = 'Verifica tu correo';
    header.append(heading);
    const message = document.createElement('p');
    message.className = 'verification-dialog-message';
    message.textContent = 'Necesitas verificar tu correo electrónico para poder realizar esta acción.';
    const help = document.createElement('p');
    help.className = 'verification-dialog-help';
    help.textContent = 'Si escribiste mal tu correo, puedes cambiarlo desde la configuración de tu cuenta.';
    const actions = document.createElement('div');
    actions.className = 'standard-dialog-actions';
    const cancel = document.createElement('button');
    cancel.type = 'button';
    cancel.textContent = 'Cancelar';
    const verify = document.createElement('a');
    verify.className = 'button primary';
    verify.href = verificationUrl;
    verify.textContent = 'Verificar correo';
    const change = document.createElement('a');
    change.className = 'button';
    change.href = emailUrl;
    change.textContent = 'Cambiar correo';
    actions.append(cancel, change, verify);
    form.append(header, message, help, actions);
    dialog.append(form);
    document.body.append(dialog);
    const close = () => {
        dialog.close();
        dialog.remove();
    };
    cancel.addEventListener('click', close);
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        close();
    }, { once: true });
    dialog.showModal();
    cancel.focus();
};

document.addEventListener('click', (event) => {
    const button = event.target.closest?.('[data-verification-required]');
    if (!button) return;
    event.preventDefault();
    openVerificationDialog(button.dataset.verificationUrl, button.dataset.emailUrl);
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy-code], [data-copy-link]');
    if (!button) return;
    const value = button.dataset.copyLink || button.closest('.code-block').querySelector('code').textContent;
    const labelNode = button.querySelector('[data-copy-label]') || button;
    const label = labelNode.textContent;
    const feedback = document.querySelector('[data-copy-feedback]');
    try {
        await navigator.clipboard.writeText(value);
        labelNode.textContent = 'Copiado';
        if (feedback) feedback.textContent = button.dataset.copyLink ? 'Enlace copiado.' : 'Código copiado.';
    } catch {
        labelNode.textContent = 'No se pudo copiar';
        if (feedback) feedback.textContent = 'No se pudo copiar al portapapeles.';
    }
    button.disabled = true;
    setTimeout(() => {
        labelNode.textContent = label;
        button.disabled = false;
        if (feedback) feedback.textContent = '';
    }, 1600);
});

document.addEventListener('click', (event) => {
    const button = event.target.closest?.('button[data-confirm]');
    if (!button || button.dataset.confirmed === 'true' || button.dataset.confirmPending === 'true') return;
    event.preventDefault();
    event.stopImmediatePropagation();
    button.dataset.confirmPending = 'true';
    openStandardDialog({
        title: 'Confirmar acción',
        message: button.dataset.confirm,
        confirmLabel: 'Confirmar',
        danger: button.dataset.confirmDanger === 'true',
    }).then((confirmed) => {
        delete button.dataset.confirmPending;
        if (!confirmed || !button.isConnected) return;
        button.dataset.confirmed = 'true';
        button.click();
        delete button.dataset.confirmed;
    });
}, true);

document.addEventListener('submit', (event) => {
    const form = event.target.closest?.('form[data-confirm]');
    if (!form || form.dataset.confirmed === 'true') return;
    const submitter = event.submitter;
    event.preventDefault();
    openStandardDialog({
        title: 'Confirmar acción',
        message: form.dataset.confirm,
        input: form.dataset.confirmInput === 'reason',
        inputRequired: form.dataset.confirmInput === 'reason',
        inputPlaceholder: 'Escribe el motivo',
        confirmLabel: 'Confirmar',
        danger: form.dataset.confirmDanger === 'true',
    }).then((confirmed) => {
        if (!confirmed) return;
        if (form.dataset.confirmInput === 'reason') {
            const reason = form.querySelector('input[name="reason"]') ?? Object.assign(document.createElement('input'), { type: 'hidden', name: 'reason' });
            reason.value = confirmed;
            if (!reason.isConnected) form.append(reason);
        }
        form.dataset.confirmed = 'true';
        form.requestSubmit(submitter);
        delete form.dataset.confirmed;
    });
}, true);

highlightCode(document);
