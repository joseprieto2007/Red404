import './rich-text.js';

if (document.querySelector('[data-editor]')) import('./editor.js');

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
