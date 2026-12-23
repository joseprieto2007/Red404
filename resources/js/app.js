import './rich-text.js';

if (document.querySelector('[data-editor]')) import('./editor.js');

const preference = document.querySelector('[data-theme-control]');
const systemTheme = matchMedia('(prefers-color-scheme: dark)');

if (preference) {
    preference.value = document.documentElement.dataset.preference || 'light';
    const applyTheme = () => {
        const theme = preference.value;
        document.documentElement.dataset.preference = theme;
        document.documentElement.dataset.theme =
            theme === 'dark' || (theme === 'system' && systemTheme.matches) ? 'dark' : 'light';
    };
    preference.addEventListener('change', () => {
        try { localStorage.setItem('red404-theme', preference.value); } catch {}
        applyTheme();
    });
    systemTheme.addEventListener('change', applyTheme);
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
