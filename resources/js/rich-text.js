const highlight = () => import('./syntax.js');

export async function highlightCode(container) {
    const blocks = container.querySelectorAll('pre code[class^="language-"]:not(.hljs)');
    if (!blocks.length) return;
    const { default: syntax } = await highlight();
    blocks.forEach((block) => syntax.highlightElement(block));
}

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy-code], [data-copy-link]');
    if (!button) return;
    const value = button.dataset.copyLink || button.closest('.code-block').querySelector('code').textContent;
    const label = button.textContent;
    const feedback = document.querySelector('[data-copy-feedback]');
    try {
        await navigator.clipboard.writeText(value);
        button.textContent = 'Copiado';
        if (feedback) feedback.textContent = button.dataset.copyLink ? 'Enlace copiado.' : 'Código copiado.';
    } catch {
        button.textContent = 'No se pudo copiar';
        if (feedback) feedback.textContent = 'No se pudo copiar al portapapeles.';
    }
    button.disabled = true;
    setTimeout(() => {
        button.textContent = label;
        button.disabled = false;
        if (feedback) feedback.textContent = '';
    }, 1600);
});

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});

highlightCode(document);
