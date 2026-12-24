import './rich-text.js';

if (document.querySelector('[data-editor]')) import('./editor.js');

const themeButton = document.querySelector('[data-theme-control]');
const systemTheme = matchMedia('(prefers-color-scheme: dark)');
const page = document.documentElement;
const applyTheme = () => {
    const theme = page.dataset.preference;
    page.dataset.theme =
        theme === 'dark' || (theme === 'system' && systemTheme.matches) ? 'dark' : 'light';
};
systemTheme.addEventListener('change', applyTheme);
applyTheme();

if (themeButton) {
    const themes = ['light', 'dark', 'system'];
    themeButton.addEventListener('click', () => {
        const theme = themes[(themes.indexOf(page.dataset.preference) + 1) % themes.length];
        page.dataset.preference = theme;
        try { localStorage.setItem('red404-theme', theme); } catch {}
        applyTheme();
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
