import './rich-text.js';

if (document.querySelector('[data-editor]')) import('./editor.js');

const themeSelect = document.querySelector('[data-theme-control]');
const systemTheme = matchMedia('(prefers-color-scheme: dark)');

if (themeSelect) {
    const page = document.documentElement;
    themeSelect.value = page.dataset.preference;
    const applyTheme = () => {
        const theme = page.dataset.preference;
        page.dataset.theme =
            theme === 'dark' || (theme === 'system' && systemTheme.matches) ? 'dark' : 'light';
    };
    themeSelect.addEventListener('change', () => {
        const theme = themeSelect.value;
        page.dataset.preference = theme;
        try { localStorage.setItem('red404-theme', theme); } catch {}
        applyTheme();
    });
    systemTheme.addEventListener('change', applyTheme);
    applyTheme();
}

const headerDisclosure = document.querySelector('[data-header-disclosure]');
if (headerDisclosure) {
    const closeOnExit = (event) => {
        if (!headerDisclosure.contains(event.target)) headerDisclosure.open = false;
    };
    document.addEventListener('click', closeOnExit);
    document.addEventListener('focusin', closeOnExit);
    headerDisclosure.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !headerDisclosure.open) return;
        event.preventDefault();
        headerDisclosure.open = false;
        headerDisclosure.querySelector('summary').focus();
    });
}

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Ocultar' : 'Mostrar';
        button.setAttribute('aria-pressed', String(show));
    });
});
